<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin(): void
{
    if (!isset($_SESSION['id'])) {
        header('Location: login.php');
        exit;
    }
}

function redirectIfAuthenticated(): void
{
    if (isset($_SESSION['id'])) {
        header('Location: index.php');
        exit;
    }
}

function logoutUser(): void
{
    $_SESSION = [];

    session_destroy();
}
