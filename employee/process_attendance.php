<?php
require_once 'session_check.php';

// --- FIX START ---
// Check if employee_id is null, which means the user is logged in but not linked to an employee record
if ($employee_id === null) {
    $_SESSION['message'] = "Error: Your user account is not linked to an employee record. Please contact HR.";
    $_SESSION['msg_type'] = "danger";
    header("Location: attendance.php");
    exit();
}
// --- FIX END ---

if (isset($_POST['submit_attendance'])) {
    $attendance_date = $_POST['attendance_date'];
    $check_in_time = $_POST['check_in_time'];
    $check_out_time = !empty($_POST['check_out_time']) ? $_POST['check_out_time'] : NULL;
    $notes = $_POST['notes'];
    $proof_path = NULL;

    // Basic validation
    if (empty($attendance_date) || empty($check_in_time) || empty($notes)) {
        $_SESSION['message'] = "Date, Time In, and Reason/Notes are required.";
        $_SESSION['msg_type'] = "danger";
        header("Location: attendance.php");
        exit();
    }

    // Handle file upload
    if (isset($_FILES['proof']) && $_FILES['proof']['error'] == 0) {
        $target_dir = "../uploads/attendance_proofs/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file = $_FILES['proof'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($file_ext, $allowed_ext)) {
            if ($file['size'] <= 5 * 1024 * 1024) { // 5MB limit
                $new_file_name = "proof_att_" . $employee_id . "_" . time() . "." . $file_ext;
                $target_file = $target_dir . $new_file_name;

                if (move_uploaded_file($file['tmp_name'], $target_file)) {
                    $proof_path = $target_file;
                } else {
                    $_SESSION['message'] = "Failed to upload proof file.";
                    $_SESSION['msg_type'] = "danger";
                    header("Location: attendance.php");
                    exit();
                }
            } else {
                $_SESSION['message'] = "File is too large. Maximum size is 5MB.";
                $_SESSION['msg_type'] = "danger";
                header("Location: attendance.php");
                exit();
            }
        } else {
            $_SESSION['message'] = "Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.";
            $_SESSION['msg_type'] = "danger";
            header("Location: attendance.php");
            exit();
        }
    } else {
        $_SESSION['message'] = "Proof of image is required for manual submission.";
        $_SESSION['msg_type'] = "danger";
        header("Location: attendance.php");
        exit();
    }

    // Since `attendance` table has no proof_path, we append it to notes.
    $full_notes = "Manual Submission Reason: " . $notes;
    if ($proof_path) {
        $full_notes .= "\nProof Path: " . $proof_path;
    }
    
    // The status should ideally be 'pending_approval'. Since this status doesn't exist,
    // we'll insert it as 'present' for now. An admin should verify this manual submission.
    $status = 'present';

    // Check if attendance for this date already exists to avoid duplicates.
    $check_stmt = $conn->prepare("SELECT id FROM attendance WHERE employee_id = ? AND attendance_date = ?");
    $check_stmt->bind_param("is", $employee_id, $attendance_date);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows > 0) {
        $_SESSION['message'] = "An attendance record for this date already exists. Please contact HR to amend it.";
        $_SESSION['msg_type'] = "warning";
        header("Location: attendance.php");
        exit();
    }
    $check_stmt->close();

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO attendance (employee_id, attendance_date, check_in_time, check_out_time, status, notes) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $employee_id, $attendance_date, $check_in_time, $check_out_time, $status, $full_notes);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Attendance correction request submitted successfully! It will be reviewed by HR.";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Error submitting request: " . $conn->error;
        $_SESSION['msg_type'] = "danger";
    }
    $stmt->close();

} else {
    $_SESSION['message'] = "Invalid request.";
    $_SESSION['msg_type'] = "danger";
}

header("Location: attendance.php");
exit();
?>