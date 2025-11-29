<?php
// Simple Router Logic

$page = isset($_GET['page']) ? $_GET['page'] : 'home';

// Public Routes
switch ($page) {
    case 'home':
        require_once '../views/home.php';
        break;
    case 'detail':
        require_once '../views/detail.php';
        break;
    case 'about':
        require_once '../views/about.php';
        break;
    case 'login':
        require_once '../views/admin/login.php';
        break;
    case 'logout':
        require_once '../admin/auth.php'; // Logic for logout
        break;

    // Admin Routes (Protected inside the views usually, or checked here)
    case 'dashboard':
    case 'admin_projects':
    case 'admin_project_form':
    case 'admin_clients':
    case 'admin_categories':
    case 'admin_users':
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?page=login");
            exit;
        }
        // Specific Admin Logic
        if ($page == 'dashboard') require_once '../views/admin/dashboard.php';
        if ($page == 'admin_projects') require_once '../views/admin/project_list.php';
        if ($page == 'admin_project_form') require_once '../views/admin/project_form.php';
        if ($page == 'admin_clients') require_once '../views/admin/client_list.php';
        if ($page == 'admin_categories') require_once '../views/admin/category_list.php';
        if ($page == 'admin_users') require_once '../views/admin/user_list.php';
        break;

    case 'generate_pdf':
         require_once '../public/generate_pdf.php';
         break;

    default:
        require_once '../views/home.php';
        break;
}
