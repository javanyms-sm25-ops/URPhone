<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/helpers.php';

// Check whether the user is logged in before accessing protected pages.
function require_login()
{
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Please sign in first.');
        redirect('../login.php');
    }
}

// Check whether the logged-in user is an administrator.
function require_admin()
{
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Please sign in first.');
        redirect('../login.php');
    }

    if (!isAdmin()) {
        setFlashMessage('error', 'Only admin can open that page.');
        redirect('../index.php');
    }
}

function require_superadmin()
{
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Please sign in first.');
        redirect('../login.php');
    }

    if (!isSuperAdmin()) {
        setFlashMessage('error', 'Only superadmin can open that page.');
        redirect('../admin/index.php');
    }
}
