<?php
require_once '../includes/session.php';
require_once '../includes/auth.php';

// Redirect to dashboard if logged in, otherwise to login
if (isLoggedIn()) {
    redirect('dashboard.php');
} else {
    redirect('login.php');
}
?> 