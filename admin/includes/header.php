<?php
/**
 * Admin Header
 * Happy Bird's Nest - Admin Panel
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/auth.php';

// Set default page title
$page_title = isset($page_title) ? $page_title : 'Admin Panel';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($page_title . ' - ' . SITE_NAME . ' Admin'); ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,500;1,600;1,700;1,800;1,900&family=Crimson+Text:ital,wght@0,400;0,600;0,700;1,400;1,600;1,700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-gold: #F2D98D;
            --secondary-gold: #F8E6A0;
            --light-gold: #FDF2C7;
            --dark-gold: #E6C068;
            --metallic-gold: linear-gradient(135deg, #F2D98D 0%, #F8E6A0 50%, #E6C068 100%);
            --pure-white: #FFFFFF;
            --cream-white: #FEFEFE;
            --soft-gray: #F8F9FA;
            --text-dark: #2C3E50;
            --text-light: #6C757D;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Crimson Text', serif;
            background: var(--soft-gray);
            color: var(--text-dark);
            line-height: 1.7;
        }
        
        .font-playfair {
            font-family: 'Playfair Display', serif;
        }
        
        .font-crimson {
            font-family: 'Crimson Text', serif;
        }
        
        .text-gold {
            color: var(--primary-gold);
        }
        
        .bg-gold {
            background-color: var(--primary-gold);
        }
        
        .bg-gradient-gold {
            background: var(--metallic-gold);
        }
        
        /* Main Layout */
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        .admin-main {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
            transition: margin-left 0.3s ease;
        }
        
        .admin-header {
            background: var(--pure-white);
            padding: 20px 30px;
            border-bottom: 1px solid #e0e0e0;
            margin-bottom: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .admin-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
            margin: 0;
        }
        
        .admin-header .breadcrumb {
            margin: 10px 0 0 0;
            background: none;
            padding: 0;
        }
        
        .admin-content {
            background: var(--pure-white);
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 30px;
        }
        
        /* Cards */
        .stat-card {
            background: var(--pure-white);
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-gold);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
            margin: 10px 0;
        }
        
        .stat-label {
            color: var(--text-light);
            font-size: 0.9rem;
            margin: 0;
        }
        
        /* Buttons */
        .btn-gold {
            background: var(--metallic-gold);
            border: none;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.3);
            color: white;
        }
        
        .btn-outline-gold {
            border: 2px solid var(--primary-gold);
            color: var(--primary-gold);
            background: transparent;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-outline-gold:hover {
            background: var(--metallic-gold);
            color: white;
        }
        
        /* Tables */
        .table {
            background: var(--pure-white);
        }
        
        .table thead th {
            background: var(--soft-gray);
            border-bottom: 2px solid var(--primary-gold);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            color: var(--text-dark);
        }
        
        .table tbody tr:hover {
            background: var(--soft-gray);
        }
        
        /* Forms */
        .form-control,
        .form-select {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-gold);
            box-shadow: 0 0 0 0.25rem rgba(242, 217, 141, 0.25);
        }
        
        /* Alerts */
        .alert {
            border-radius: 8px;
            border: none;
        }
        
        /* Badges */
        .badge {
            padding: 5px 12px;
            border-radius: 12px;
            font-weight: 600;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .admin-main {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <?php include __DIR__ . '/sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="admin-header">
                <h1><?php echo htmlspecialchars($page_title); ?></h1>
                <?php if (isset($breadcrumbs) && is_array($breadcrumbs)): ?>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <?php foreach ($breadcrumbs as $index => $breadcrumb): ?>
                                <?php if ($index === count($breadcrumbs) - 1): ?>
                                    <li class="breadcrumb-item active" aria-current="page">
                                        <?php echo htmlspecialchars($breadcrumb['label']); ?>
                                    </li>
                                <?php else: ?>
                                    <li class="breadcrumb-item">
                                        <a href="<?php echo htmlspecialchars($breadcrumb['url']); ?>" style="color: var(--primary-gold);">
                                            <?php echo htmlspecialchars($breadcrumb['label']); ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ol>
                    </nav>
                <?php endif; ?>
            </div>
            
            <div class="admin-content">

