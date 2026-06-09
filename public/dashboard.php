<?php
require_once '../includes/session.php';
require_once '../includes/auth.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$userData = getUserData($_SESSION['user_id']);
$remainingCooldown = getRemainingCooldown($_SESSION['user_id']);
$canClick = canUserClick($_SESSION['user_id']);

// Check if there's an active cooldown for JavaScript
$hasActiveCooldown = $remainingCooldown > 0;

// Get bonus progress
$bonusProgress = getBonusProgress($_SESSION['user_id']);

// Handle AJAX click request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'click') {
    error_log('Click request received');
    
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        error_log('CSRF token verification failed');
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }
    
    error_log('CSRF token verified successfully');
    
    if (!canUserClick($_SESSION['user_id'])) {
        error_log('User cannot click - cooldown active');
        echo json_encode(['success' => false, 'message' => 'Please wait for cooldown']);
        exit;
    }
    
    error_log('User can click, updating points');
    
    if (updateUserPoints($_SESSION['user_id'])) {
        // Get the points that were actually awarded
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT points_earned FROM points_history WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $lastPoints = $stmt->fetch();
        $pointsAwarded = $lastPoints['points_earned'] ?? 10;
        
        $_SESSION['points'] += $pointsAwarded;
        echo json_encode(['success' => true, 'points' => $_SESSION['points'], 'points_awarded' => $pointsAwarded]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update points']);
    }
    exit;
}

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Click Reward System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Click Reward System</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!
                </span>
                <a class="nav-link active" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="leaderboard.php">Leaderboard</a>
                <?php if (isAdmin()): ?>
                    <a class="nav-link" href="../admin/users.php">Admin Panel</a>
                <?php endif; ?>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <!-- Points Display -->
            <div class="col-md-4 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Your Points</h5>
                    </div>
                    <div class="card-body text-center">
                        <h2 class="text-primary" id="points-display"><?php echo $_SESSION['points']; ?></h2>
                        <p class="text-muted">Total Points Earned</p>
                    </div>
                </div>
            </div>

            <!-- Click Button -->
            <div class="col-md-8 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Click to Earn Points</h5>
                    </div>
                    <div class="card-body text-center">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" id="has-active-cooldown" value="<?php echo $hasActiveCooldown ? '1' : '0'; ?>">
                        <input type="hidden" id="remaining-cooldown" value="<?php echo $remainingCooldown; ?>">
                        <button id="click-btn" class="btn btn-success btn-lg">
                            <i class="fas fa-mouse-pointer"></i> Click to Earn Points
                        </button>
                        
                        <div id="cooldown-display" class="mt-3">
                            <!-- Timer will be shown here when button is clicked -->
                        </div>
                        
                        <div id="click-result" class="mt-3"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Instructions -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">How it Works</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success"></i> Click the button to earn 10 points normally</li>
                            <li><i class="fas fa-star text-warning"></i> Every 10th click gives 25 bonus points!</li>
                            <li><i class="fas fa-clock text-warning"></i> 5-second cooldown between clicks</li>
                            <li><i class="fas fa-trophy text-primary"></i> Accumulate points to climb the leaderboard</li>
                            <li><i class="fas fa-shield-alt text-info"></i> Your progress is saved automatically</li>
                        </ul>
                        <div class="text-center mt-3">
                            <a href="leaderboard.php" class="btn btn-warning">
                                <i class="fas fa-trophy"></i> View Leaderboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script src="assets/dashboard.js"></script>
</body>
</html> 