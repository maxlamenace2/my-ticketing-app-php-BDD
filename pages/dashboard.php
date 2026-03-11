<?php
    session_start();

    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php");
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // 1. Connexion BDD
    $dsn = "mysql:host=localhost:3306;dbname=myappticketing;charset=utf8mb4";
    $user = "root";
    $password = "root"; 

    try {
        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
    } catch (PDOException $e) {
        die("Erreur connexion : " . $e->getMessage());
    }



    // tickets Payants
    $sqlPayants = "SELECT t.id, t.title, p.name as project_name 
                FROM tickets t 
                LEFT JOIN project_ticket pt ON t.id = pt.ticket_id
                LEFT JOIN projects p ON pt.project_id = p.id
                JOIN project_account pa ON p.id = pa.project_id
                WHERE t.billing_type = 'billable' AND pa.account_id = :user_id
                ORDER BY t.id DESC LIMIT 5";
    $stmtPayants = $pdo->prepare($sqlPayants);
    $stmtPayants->execute([':user_id' => $user_id]);
    $ticketsPayants = $stmtPayants->fetchAll();

    //tickets Gratuits 
    $sqlGratuits = "SELECT t.id, t.title, p.name as project_name 
                    FROM tickets t 
                    LEFT JOIN project_ticket pt ON t.id = pt.ticket_id
                    LEFT JOIN projects p ON pt.project_id = p.id
                    JOIN project_account pa ON p.id = pa.project_id
                    WHERE t.billing_type = 'included' AND pa.account_id = :user_id
                    ORDER BY t.id DESC LIMIT 5";
    $stmtGratuits = $pdo->prepare($sqlGratuits);
    $stmtGratuits->execute([':user_id' => $user_id]);
    $ticketsGratuits = $stmtGratuits->fetchAll();

    //Clients Projets 
    $sqlClients = "SELECT c.nom_client, p.name as project_name, p.id as project_id 
                FROM client c
                JOIN project_client pc ON c.id_client = pc.client_id
                JOIN projects p ON pc.project_id = p.id
                JOIN project_account pa ON p.id = pa.project_id
                WHERE pa.account_id = :user_id
                ORDER BY c.id_client DESC LIMIT 5";
    $stmtClients = $pdo->prepare($sqlClients);
    $stmtClients->execute([':user_id' => $user_id]);
    $clientsList = $stmtClients->fetchAll();

    // 3 tickets recent
    $sqlRecent = "SELECT t.id, t.title 
                FROM tickets t
                JOIN project_ticket pt ON t.id = pt.ticket_id
                JOIN project_account pa ON pt.project_id = pa.project_id
                WHERE pa.account_id = :user_id
                ORDER BY t.created_at DESC LIMIT 3";
    $stmtRecent = $pdo->prepare($sqlRecent);
    $stmtRecent->execute([':user_id' => $user_id]);
    $ticketsRecent = $stmtRecent->fetchAll();

?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <title>Dashboard</title>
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

        <main class="dashboard-main">

            <section class="dashboard-info-left">
                <div class="dashboard-box stat-box-left">
                    <h3 class="box-title-left">Ticket Past Due</h3>
                    <div class="stat-content-left">
                        <div class="stat-icon">⚠️</div> 
                        <span class="stat-number-left">5</span>
                    </div>
                </div>

                <div class="dashboard-box stat-box-left">
                    <h3 class="box-title-left">New Tickets Today</h3>
                    <div class="stat-content-left">
                        <div class="stat-icon">Wait</div>
                        <span class="stat-number-left">45</span>
                    </div>
                </div>

                <div class="dashboard-box stat-box-left">
                    <h3 class="box-title-left">Tickets Closed Today</h3>
                    <div class="stat-content-left">
                        <div class="stat-icon">✔</div>
                        <span class="stat-number-left">22</span>
                    </div>
                </div>
            </section>

            <section class="dashboard-info-center">
                
                <div class="dashboard-box">
                    <h2 class="section-title">Ticket Payant</h2>
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Project</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ticketsPayants)): ?>
                                <tr><td colspan="3" style="text-align: center; color: #8F9BBA;">Aucun ticket payant</td></tr>
                            <?php else: ?>
                                <?php foreach ($ticketsPayants as $tp): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($tp['title']) ?></td>
                                        <td><?= htmlspecialchars($tp['project_name'] ?? 'Non défini') ?></td>
                                        <td><a href="ticket-detail.php?id=<?= $tp['id'] ?>" class="action-btn">Open</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="dashboard-box">
                    <h2 class="section-title">Ticket Gratuit</h2>
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Project</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ticketsGratuits)): ?>
                                <tr><td colspan="3" style="text-align: center; color: #8F9BBA;">Aucun ticket gratuit</td></tr>
                            <?php else: ?>
                                <?php foreach ($ticketsGratuits as $tg): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($tg['title']) ?></td>
                                        <td><?= htmlspecialchars($tg['project_name'] ?? 'Non défini') ?></td>
                                        <td><a href="ticket-detail.php?id=<?= $tg['id'] ?>" class="action-btn">Open</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </section>

            <section class="dashboard-info-right">
                <div class="dashboard-box">
                    <h2 class="section-title">Ticket Recent</h2> 
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ticketsRecent)): ?>
                                <tr>
                                    <td colspan="2" style="text-align: center; color: #8F9BBA;">Aucun ticket récent</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ticketsRecent as $tr): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($tr['title']) ?></td>
                                        <td style="text-align: right;">
                                            <a href="ticket-detail.php?id=<?= $tr['id'] ?>" class="action-btn">Open</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="dashboard-box">
                    <h2 class="section-title">Liste des clients</h2> 
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>Client Name</th>
                                <th style="text-align: right;">Project</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($clientsList)): ?>
                                <tr>
                                    <td colspan="2" style="text-align: center; color: #8F9BBA;">Aucun client trouvé</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($clientsList as $client): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($client['nom_client']) ?></strong><br>
                                            <span style="font-size: 12px; color: #8F9BBA; font-weight: normal;"><?= htmlspecialchars($client['project_name']) ?></span>
                                        </td>
                                        <td style="text-align: right;">
                                            <a href="project-detail.php?id=<?= $client['project_id'] ?>" class="action-btn">View</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </div>


    <script src="../assets/js/script.js"></script>

        

</body>
</body>
</html>