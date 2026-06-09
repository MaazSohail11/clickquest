<?php
require_once 'db.php';
require_once 'session.php';

// User registration
function registerUser($username, $email, $password) {
    $pdo = getDBConnection();
    
    // Validate input
    if (empty($username) || empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'All fields are required'];
    }
    
    if (!isValidEmail($email)) {
        return ['success' => false, 'message' => 'Invalid email format'];
    }
    
    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters'];
    }
    
    if (strlen($username) < 3) {
        return ['success' => false, 'message' => 'Username must be at least 3 characters'];
    }
    
    // Check if username or email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([sanitizeInput($username), sanitizeInput($email)]);
    
    if ($stmt->rowCount() > 0) {
        return ['success' => false, 'message' => 'Username or email already exists'];
    }
    
    // Hash password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new user
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
        $stmt->execute([sanitizeInput($username), sanitizeInput($email), $passwordHash]);
        
        return ['success' => true, 'message' => 'Registration successful! Please login.'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    }
}

// User login
function loginUser($username, $password) {
    $pdo = getDBConnection();
    
    if (empty($username) || empty($password)) {
        return ['success' => false, 'message' => 'Username and password are required'];
    }
    
    // Get user by username or email
    $stmt = $pdo->prepare("SELECT id, username, email, password_hash, points, is_admin FROM users WHERE username = ? OR email = ?");
    $stmt->execute([sanitizeInput($username), sanitizeInput($username)]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
    
    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['points'] = $user['points'];
    $_SESSION['is_admin'] = $user['is_admin'];
    
    return ['success' => true, 'message' => 'Login successful!'];
}

// Get user data
function getUserData($userId) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, username, email, points, last_click_time, is_admin FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

// Calculate dynamic points based on click count
function calculatePoints($userId) {
    $pdo = getDBConnection();
    
    // Get total clicks for this user
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_clicks FROM points_history WHERE user_id = ? AND action_type = 'click'");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    $totalClicks = $result['total_clicks'] + 1; // +1 for current click
    
    // Bonus pattern: every 10th click gives 25 points, others give 10
    if ($totalClicks % 10 == 0) {
        return 25; // Bonus points
    } else {
        return 10; // Regular points
    }
}

// Update user points with dynamic calculation
function updateUserPoints($userId, $points = null, $actionType = 'click') {
    $pdo = getDBConnection();
    
    // Calculate points dynamically if not provided
    if ($points === null) {
        $points = calculatePoints($userId);
    }
    
    error_log("Updating points for user $userId: +$points (dynamic calculation)");
    
    try {
        $pdo->beginTransaction();
        
        // Update user points
        $stmt = $pdo->prepare("UPDATE users SET points = points + ?, last_click_time = NOW() WHERE id = ?");
        $result = $stmt->execute([$points, $userId]);
        
        error_log("Points update result: " . ($result ? 'success' : 'failed'));
        
        // Log points history
        $stmt = $pdo->prepare("INSERT INTO points_history (user_id, points_earned, action_type) VALUES (?, ?, ?)");
        $historyResult = $stmt->execute([$userId, $points, $actionType]);
        
        error_log("History insert result: " . ($historyResult ? 'success' : 'failed'));
        
        $pdo->commit();
        error_log("Transaction committed successfully");
        return true;
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $pdo->rollBack();
        return false;
    }
}

// Check if user can click (10 second cooldown)
function canUserClick($userId) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT last_click_time FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    error_log("Checking if user $userId can click");
    error_log("User data: " . print_r($user, true));
    
    if (!$user || !$user['last_click_time']) {
        error_log("User can click - no previous click time");
        return true;
    }
    
    $lastClick = strtotime($user['last_click_time']);
    $currentTime = time();
    $timeDiff = $currentTime - $lastClick;
    
    error_log("Last click: $lastClick, Current time: $currentTime, Time diff: $timeDiff");
    
    // If time difference is negative (timezone issue) or more than 5 seconds, user can click
    if ($timeDiff < 0 || $timeDiff >= 5) {
        error_log("User can click - time difference allows it");
        return true;
    }
    
    error_log("User cannot click - cooldown active");
    return false;
}

// Get remaining cooldown time
function getRemainingCooldown($userId) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT last_click_time FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user || !$user['last_click_time']) {
        return 0;
    }
    
    $lastClick = strtotime($user['last_click_time']);
    $currentTime = time();
    $timeDiff = $currentTime - $lastClick;
    
    // If time difference is negative (timezone issue) or more than 5 seconds, no cooldown
    if ($timeDiff < 0 || $timeDiff >= 5) {
        return 0;
    }
    
    $remaining = 5 - $timeDiff;
    
    // Ensure we never return more than 5 seconds
    return min(5, max(0, $remaining));
}

// Get user's progress toward next bonus
function getBonusProgress($userId) {
    $pdo = getDBConnection();
    
    // Get total clicks for this user
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_clicks FROM points_history WHERE user_id = ? AND action_type = 'click'");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    $totalClicks = $result['total_clicks'];
    
    // Calculate progress toward next bonus (every 10th click)
    $clicksUntilBonus = 10 - ($totalClicks % 10);
    if ($clicksUntilBonus === 10) {
        $clicksUntilBonus = 0; // Next click is a bonus
    }
    
    return [
        'total_clicks' => $totalClicks,
        'clicks_until_bonus' => $clicksUntilBonus,
        'next_click_is_bonus' => $clicksUntilBonus === 0
    ];
}
?> 