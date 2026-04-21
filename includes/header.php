<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>PetZen - Where Pet Care Meets Simplicity</title>
    
    <!-- Bootstrap 3 CSS -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    
    <!-- Font Awesome 4.7 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&family=Quicksand:wght@500;700;800&display=swap" rel="stylesheet">
    
    <!-- Meta Tags -->
    <meta name="description" content="PetZen - Complete pet care services platform. Book grooming, boarding, veterinary care, pet sitting, and adoption services.">
    <meta name="keywords" content="pet care, pet grooming, pet boarding, veterinary, pet sitting, pet adoption">
    <meta name="author" content="PetZen">
</head>
<body>
    <!-- Header -->
    <header class="site-header">
        <div class="header-container">
            <div class="header-left">
                <a href="index.php" class="brand" aria-label="PetZen home">
                    <span class="brand-icon"><i class="fa fa-paw"></i></span>
                    <span class="brand-text">PetZen</span>
                </a>
            </div>
            
            <nav class="main-nav">
                <a href="#services" class="nav-link">Services</a>
                <a href="#features" class="nav-link">Features</a>
                <a href="#adoption" class="nav-link">Adoption</a>
                <a href="provider/register.php" class="nav-link">Become Provider</a>
            </nav>
            
            <div class="header-right">
                <?php if (isLoggedIn()): ?>
                    <div class="user-menu">
                        <button class="user-menu-toggle">
                            <i class="fa fa-user-circle"></i>
                            <span><?php echo $_SESSION['user_name']; ?></span>
                            <i class="fa fa-chevron-down"></i>
                        </button>
                        <div class="user-dropdown">
                            <?php if (isAdmin()): ?>
                                <a href="admin/"><i class="fa fa-cog"></i> Admin Dashboard</a>
                            <?php elseif (isProvider()): ?>
                                <a href="provider/dashboard.php"><i class="fa fa-briefcase"></i> Provider Dashboard</a>
                            <?php else: ?>
                                <a href="dashboard/"><i class="fa fa-user"></i> My Dashboard</a>
                            <?php endif; ?>
                            <a href="api/auth.php?action=logout"><i class="fa fa-sign-out"></i> Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="#" class="header-link" data-toggle="modal" data-target="#authModal">Log in</a>
                    <a href="#" class="header-link" data-toggle="modal" data-target="#bookingModal">Book now</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <style>
    .site-header {
        background: white;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        position: fixed;
        top: 0;
        width: 100%;
        z-index: 1000;
    }
    
    .header-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 15px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .header-left {
        display: flex;
        align-items: center;
    }
    
    .brand {
        display: flex;
        align-items: center;
        text-decoration: none;
        color: var(--text);
    }
    
    .brand-icon {
        width: 40px;
        height: 40px;
        background: var(--primary);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 10px;
        font-size: 18px;
    }
    
    .brand-text {
        font-size: 24px;
        font-weight: 700;
        color: var(--primary);
    }
    
    .main-nav {
        display: flex;
        gap: 30px;
        align-items: center;
    }
    
    .nav-link {
        text-decoration: none;
        color: var(--text);
        font-weight: 600;
        transition: color 0.3s ease;
    }
    
    .nav-link:hover {
        color: var(--primary);
    }
    
    .header-right {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .header-link {
        text-decoration: none;
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .header-link:first-child {
        color: var(--text);
        border: 1px solid var(--border);
    }
    
    .header-link:first-child:hover {
        background: var(--secondary);
        color: white;
    }
    
    .header-link:last-child {
        background: var(--primary);
        color: white;
    }
    
    .header-link:last-child:hover {
        background: var(--secondary);
    }
    
    .user-menu {
        position: relative;
    }
    
    .user-menu-toggle {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        border: 1px solid var(--border);
        border-radius: 25px;
        background: white;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .user-menu-toggle:hover {
        background: var(--light);
    }
    
    .user-dropdown {
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        border: 1px solid var(--border);
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        min-width: 200px;
        display: none;
        margin-top: 5px;
    }
    
    .user-menu:hover .user-dropdown {
        display: block;
    }
    
    .user-dropdown a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        text-decoration: none;
        color: var(--text);
        transition: background 0.3s ease;
    }
    
    .user-dropdown a:hover {
        background: var(--light);
    }
    
    .user-dropdown a i {
        width: 16px;
    }
    
    /* Mobile Responsive */
    @media (max-width: 768px) {
        .header-container {
            flex-wrap: wrap;
        }
        
        .main-nav {
            display: none;
        }
        
        .header-right {
            order: 2;
        }
    }
    </style>
