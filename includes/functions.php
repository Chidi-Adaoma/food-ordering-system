<?php
// includes/functions.php

// A simple utility to check if the user is authenticated as an admin
function checkAdminAuth() {
    session_start();
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header('Location: admin_login.php');
        exit;
    }
}
?>