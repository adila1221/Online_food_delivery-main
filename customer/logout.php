<?php
require_once __DIR__ . '/../session_bootstrap.php';
session_unset(); // Remove all session variables
session_destroy(); // Destroy the session
header("Location: home.php"); // Redirect back to home
exit();
?>