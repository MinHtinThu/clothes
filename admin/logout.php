<?php
require_once 'includes/admin_auth.php';

// Perform admin logout
adminLogout();

// Redirect to login page
header('Location: /clothes/admin/login.php?message=logged_out');
exit();
?>