<?php
    session_start();


    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php");
        exit();
    }


    $premiere_lettre = strtoupper(substr($_SESSION['user_prenom'], 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/my-account.css">
    <title>my-account</title>
</head>
<body class="dashboard-page">

    <header class="header">
        <div class="brand-logo">
            <img src="../assets/img/logo_b.png" alt="Logo MyTicket">
        </div>

        <div class="header-controls">
            
            <a href="my-account.php" class="icon-link">
                <img src="../assets/img/account_logo.png" alt="Mon Compte">
            </a>

            <a href="parametre.php" class="icon-link">
                <img src="../assets/img/parametre_logo.png" alt="Paramètres">
            </a>

            <button class="menu-toggle" id="mobile-menu-btn">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </header>

    <div class="app-container">
        <aside class="sidebar">
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="projects-list.php">Projects</a></li>
                    <li><a href="tickets-list.php">Tickets</a></li>
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="../index.php">Logout</a></li>
                </ul>
            </nav>
        </aside>

        <main class="my-account-main">
            
            <div class="page-header">
                <h1>My Account</h1>
                <p>Manage your profile information and security settings</p>
            </div>

            <div class="account-grid">
                
                <section class="card profile-card">
                    <div class="profile-header">
                        <div class="avatar-circle">
                            <span><?= $premiere_lettre ?></span> 
                        </div>
                        <h2 class="user-name"><?= htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']) ?></h2>
                        <span class="role-badge">Membre Officiel</span>
                    </div>
                    
                    <div class="profile-details">
                        <div class="detail-group">
                            <label>Email Address</label>
                            <p><?= htmlspecialchars($_SESSION['user_email']) ?></p>
                        </div>
                        <div class="detail-group">
                            <label>Member Since</label>
                            <p><?= date('M Y', strtotime($_SESSION['user_created'])) ?></p>
                        </div>
                    </div>
                </section>

                <section class="card security-card">
                    <h2>Security Settings</h2>
                    <form action="" method="POST" class="password-form">
                        
                        <div class="form-group">
                            <label for="current-pwd">Current Password</label>
                            <input type="password" id="current-pwd" placeholder="Enter current password">
                        </div>

                        <div class="form-group">
                            <label for="new-pwd">New Password</label>
                            <input type="password" id="new-pwd" placeholder="Enter new password">
                        </div>

                        <div class="form-group">
                            <label for="confirm-pwd">Confirm New Password</label>
                            <input type="password" id="confirm-pwd" placeholder="Repeat new password">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Update Password</button>
                        </div>
                    </form>
                </section>

            </div>
        </main>
    </div>


    <script src="../assets/js/script.js"></script>

        

</body>
</body>
</html>