<?php
require_once '../includes/session.php';
require_once '../includes/auth.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Get top 100 users by points
function getTopUsers($limit = 100) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT username, points, last_click_time 
        FROM users 
        ORDER BY points DESC, last_click_time ASC 
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

$topUsers = getTopUsers();
$userRank = null;

// Get current user's rank
function getUserRank($userId) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT COUNT(*) + 1 as rank
        FROM users 
        WHERE points > (SELECT points FROM users WHERE id = ?)
    ");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result['rank'] ?? 'N/A';
}

$userRank = getUserRank($_SESSION['user_id']);
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard - Click Reward System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Click Reward System</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!
                </span>
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link active" href="leaderboard.php">Leaderboard</a>
                <?php if (isAdmin()): ?>
                    <a class="nav-link" href="../admin/users.php">Admin Panel</a>
                <?php endif; ?>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- User Rank Card -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Your Ranking</h5>
                    </div>
                    <div class="card-body text-center">
                        <h2 class="text-primary">Rank #<?php echo $userRank; ?></h2>
                        <p class="text-muted">You have <?php echo $_SESSION['points']; ?> points</p>
                        <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Leaderboard -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="fas fa-trophy"></i> Top 100 Leaderboard
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">Username</th>
                                        <th scope="col">Points</th>
                                        <th scope="col">Last Click</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topUsers as $index => $user): ?>
                                        <tr class="<?php echo ($user['username'] === $_SESSION['username']) ? 'table-primary' : ''; ?>">
                                            <td>
                                                <?php if ($index < 3): ?>
                                                    <span class="badge ranking-<?php echo $index + 1; ?>">
                                                        <?php echo $index + 1; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <strong><?php echo $index + 1; ?></strong>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($user['username'] === $_SESSION['username']): ?>
                                                    <strong><?php echo htmlspecialchars($user['username']); ?> (You)</strong>
                                                <?php else: ?>
                                                    <?php echo htmlspecialchars($user['username']); ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-success"><?php echo number_format($user['points']); ?></span>
                                            </td>
                                            <td>
                                                <?php if ($user['last_click_time']): ?>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, Y g:i A', strtotime($user['last_click_time'])); ?>
                                                    </small>
                                                <?php else: ?>
                                                    <small class="text-muted">Never</small>
                                                <?php endif; ?>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html> 