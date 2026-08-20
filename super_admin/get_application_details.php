<?php
session_start();
include 'auth.php';
include '../includes/config.php';

checkAdminAccess();
$current_admin_id = (int)($_SESSION['user_id'] ?? 0);
$is_super_admin_user = $current_admin_id > 0 && function_exists('isSuperAdmin')
    ? isSuperAdmin($conn, $current_admin_id)
    : (strtolower(trim((string)($_SESSION['role_name'] ?? ''))) === 'super_admin');
if (!$is_super_admin_user) {
    denyAdminAccess('Access Denied: Only the system owner (super admin) can access Business Applications.');
}

if (!isset($_GET['id'])) {
    die("Invalid application");
}

$app_id = intval($_GET['id']);

// Get application details
$app_query = "SELECT * FROM franchise_applications WHERE id = ?";
$stmt = mysqli_prepare($conn, $app_query);
mysqli_stmt_bind_param($stmt, "i", $app_id);
mysqli_stmt_execute($stmt);
$app_result = mysqli_stmt_get_result($stmt);
$app = mysqli_fetch_assoc($app_result);
mysqli_stmt_close($stmt);

if (!$app) {
    die("Application not found");
}

// Get documents
$docs_query = "SELECT * FROM franchise_documents WHERE application_id = ?";
$stmt = mysqli_prepare($conn, $docs_query);
mysqli_stmt_bind_param($stmt, "i", $app_id);
mysqli_stmt_execute($stmt);
$docs_result = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);

// Get applicant info
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($stmt, "i", $app['user_id']);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($user_result);
mysqli_stmt_close($stmt);
?>

<div class="application-details">
    <div class="app-header">
        <h4><?php echo htmlspecialchars($app['application_number']); ?></h4>
        <span class="status-badge badge-<?php echo str_replace(' ', '-', $app['status']); ?>"><?php echo ucfirst($app['status']); ?></span>
    </div>
    
    <div class="app-info-grid">
        <div class="info-section">
            <h6>Applicant Information</h6>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($user['full_name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
        </div>
        
        <div class="info-section">
            <h6>Business Information</h6>
            <p><strong>Business Name:</strong> <?php echo htmlspecialchars($app['business_name']); ?></p>
            <p><strong>Business Type:</strong> <?php echo ucfirst($app['business_type']); ?></p>
            <p><strong>TIN:</strong> <?php echo htmlspecialchars($app['tin_number']); ?></p>
        </div>
    </div>
    
    <div class="app-section">
        <h6>Business Details</h6>
        <div class="detail-row">
            <span>Business Address:</span>
            <p><?php echo nl2br(htmlspecialchars($app['business_address'])); ?></p>
        </div>
        <div class="detail-row">
            <span>Proposed Location:</span>
            <p><?php echo nl2br(htmlspecialchars($app['proposed_location'])); ?></p>
        </div>
        <div class="detail-row">
            <span>Capital Investment:</span>
            <p>₱<?php echo number_format($app['capital_investment'], 2); ?></p>
        </div>
        <div class="detail-row">
            <span>Business Experience:</span>
            <p><?php echo nl2br(htmlspecialchars($app['business_experience'])); ?></p>
        </div>
        <div class="detail-row">
            <span>Marketing Plan:</span>
            <p><?php echo nl2br(htmlspecialchars($app['marketing_plan'])); ?></p>
        </div>
    </div>
    
    <div class="app-documents">
        <h6>Submitted Documents</h6>
        <div class="documents-list">
            <?php
            $doc_types = [
                'dti_doc' => 'DTI Document',
                'bir_doc' => 'BIR Document',
                'mayor_doc' => "Mayor's Permit",
                'valid_id' => 'Valid ID',
                'address_proof' => 'Address Proof',
                'bank_proof' => 'Bank Proof'
            ];
            
            while ($doc = mysqli_fetch_assoc($docs_result)) {
                $doc_type_name = $doc_types[$doc['document_type']] ?? $doc['document_type'];
                echo "
                <div class='doc-item'>
                    <i class='fas fa-file-pdf'></i>
                    <span>{$doc_type_name}</span>
                    <a href='../" . htmlspecialchars($doc['file_path']) . "' target='_blank' class='btn-icon-sm'>
                        <i class='fas fa-download'></i>
                    </a>
                </div>
                ";
            }
            ?>
        </div>
    </div>
    
    <?php if ($app['status'] === 'pending'): ?>
        <div class="app-actions">
            <form method="POST" action="../super_admin/franchise_applications.php" id="appForm">
                <input type="hidden" name="app_id" value="<?php echo $app_id; ?>">
                <input type="hidden" name="app_action" id="app_action" value="">
                
                <div class="form-group">
                    <label>Admin Notes</label>
                    <textarea name="admin_notes" class="form-control" rows="3"><?php echo htmlspecialchars($app['admin_notes'] ?? ''); ?></textarea>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" name="app_action" value="approve" class="btn btn-success">
                        <i class="fas fa-check"></i> Approve Application
                    </button>
                    <button type="button" class="btn btn-danger" onclick="handleReject('<?php echo htmlspecialchars($app['application_number']); ?>', <?php echo $app_id; ?>)">
                        <i class="fas fa-times"></i> Reject Application
                    </button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="app-notes">
            <h6>Admin Notes</h6>
            <p><?php echo nl2br(htmlspecialchars($app['admin_notes'] ?? 'No notes')); ?></p>
            <small>Reviewed by: <?php echo htmlspecialchars($app['admin_id']); ?> on <?php echo date('M d, Y H:i', strtotime($app['reviewed_at'])); ?></small>
        </div>
    <?php endif; ?>
</div>

<style>
.application-details {
    padding: 20px 0;
}
.app-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #eee;
}
.app-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}
.info-section h6 {
    font-weight: 600;
    margin-bottom: 12px;
    color: #333;
}
.info-section p {
    margin: 6px 0;
    font-size: 14px;
}
.app-section {
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}
.app-section h6 {
    font-weight: 600;
    margin-bottom: 12px;
    color: #333;
}
.detail-row {
    margin-bottom: 12px;
}
.detail-row span {
    font-weight: 600;
    color: #666;
}
.detail-row p {
    margin: 4px 0 0 0;
    color: #333;
    font-size: 14px;
}
.documents-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.doc-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    background: #f5f5f5;
    border-radius: 4px;
    font-size: 14px;
}
.doc-item i {
    color: #dc3545;
}
.app-actions {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}
.form-group {
    margin-bottom: 15px;
}
.action-buttons {
    display: flex;
    gap: 10px;
}
.action-buttons .btn {
    flex: 1;
}
</style>
