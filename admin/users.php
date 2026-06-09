<?php
require_once '../includes/session.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';

// Redirect if not logged in or not admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../public/login.php');
}

$pdo = getDBConnection();
$message = '';

// Handle point adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid request. Please try again.';
    } else {
        $userId = (int)($_POST['user_id'] ?? 0);
        $points = (int)($_POST['points'] ?? 0);
        
        if ($userId && $points !== 0) {
            if (updateUserPoints($userId, $points, 'admin_adjustment')) {
                $message = 'Points updated successfully!';
            } else {
                $message = 'Failed to update points.';
            }
        }
    }
}

// Get all users with their points
$stmt = $pdo->prepare("
    SELECT id, username, email, points, last_click_time, is_admin, created_at 
    FROM users 
    ORDER BY points DESC, username ASC
");
$stmt->execute();
$users = $stmt->fetchAll();

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Click Reward System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">Admin Panel</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Admin: <?php echo htmlspecialchars($_SESSION['username']); ?>
                </span>
                <a class="nav-link" href="../public/dashboard.php">Dashboard</a>
                <a class="nav-link" href="../public/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">User Management</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
                        <?php endif; ?>
                        
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Rank</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Points</th>
                                        <th>Last Click</th>
                                        <th>Joined</th>
                                        <th>Role</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $index => $user): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-<?php echo $index < 3 ? 'warning' : 'secondary'; ?>">
                                                    #<?php echo $index + 1; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                                <?php if ($user['is_admin']): ?>
                                                    <span class="badge bg-danger">Admin</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td>
                                                <span class="badge bg-primary fs-6">
                                                    <?php echo number_format($user['points']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($user['last_click_time']): ?>
                                                    <?php echo date('M j, Y g:i A', strtotime($user['last_click_time'])); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Never</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                            <td>
                                                <?php if ($user['is_admin']): ?>
                                                    <span class="badge bg-danger">Admin</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">User</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#adjustModal" 
                                                        data-user-id="<?php echo $user['id']; ?>"
                                                        data-username="<?php echo htmlspecialchars($user['username']); ?>"
                                                        data-current-points="<?php echo $user['points']; ?>">
                                                    Adjust Points
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Adjust Points Modal -->
    <div class="modal fade" id="adjustModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Adjust Points</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" value="adjust_points">
                        <input type="hidden" name="user_id" id="modal-user-id">
                        
                        <div class="mb-3">
                            <label class="form-label">User</label>
                            <input type="text" class="form-control" id="modal-username" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Current Points</label>
                            <input type="text" class="form-control" id="modal-current-points" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="points" class="form-label">Points Adjustment</label>
                            <input type="number" class="form-control" id="points" name="points" required>
                            <div class="form-text">Use positive numbers to add points, negative to subtract</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Points</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle modal data
        document.addEventListener('DOMContentLoaded', function() {
            const adjustModal = document.getElementById('adjustModal');
            if (adjustModal) {
                adjustModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const userId = button.getAttribute('data-user-id');
                    const username = button.getAttribute('data-username');
                    const currentPoints = button.getAttribute('data-current-points');
                    
                    document.getElementById('modal-user-id').value = userId;
                    document.getElementById('modal-username').value = username;
                    document.getElementById('modal-current-points').value = currentPoints;
                    document.getElementById('points').value = '';
                });
            }
        });
    </script>
</body>
</html> 