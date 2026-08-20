<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../includes/config.php';
$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($action === 'get_unread') {
    $stmt = $conn->prepare("SELECT id, title, message, type, related_id, created_at FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 10");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $notifications = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['notifications' => $notifications]);
    $stmt->close();
} elseif ($action === 'count') {
    $stmt = $conn->prepare("SELECT COUNT(*) AS unread_count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    echo json_encode(['unread_count' => intval($row['unread_count'] ?? 0)]);
    $stmt->close();
} elseif ($action === 'mark_read' && isset($_GET['id'])) {
    $notif_id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();
    echo json_encode(['success' => true]);
    $stmt->close();
} elseif ($action === 'mark_all_read') {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    echo json_encode(['success' => true]);
    $stmt->close();
} else {
    echo json_encode(['error' => 'Invalid action']);
}

$conn->close();
?>
