<?php
include('../connection.php');
require_once __DIR__ . '/../session_bootstrap.php';

if (isset($_POST['submit_login'])) {
    $user_input = trim($_POST['email'] ?? '');
    $password = $_POST['password'];

    $stmt = mysqli_prepare($connect, "SELECT user_id, username, email, role, password_hash FROM Users WHERE (email = ? OR username = ?) AND role = 'customer' AND is_active = 1 LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'ss', $user_input, $user_input);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    if ($res && mysqli_num_rows($res) == 1) {
        $row = mysqli_fetch_assoc($res);
        
        // 3. Verify password against 'password_hash' column
        if (password_verify($password, $row['password_hash'])) {
            
            session_regenerate_id(true);
            // Set sessions after verifying the active customer account.
            $_SESSION['user_id'] = $row['user_id']; 
            $_SESSION['username'] = $row['username'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['role'] = $row['role'];

            // Redirect to home
            header("Location: home.php?login=success");
            exit();
        } else {
            // Wrong password
            header("Location: login.php?error=wrong_credentials");
            exit();
        }
    } else {
        // User not found or inactive
        header("Location: login.php?error=user_not_found");
        exit();
    }
}
?>
