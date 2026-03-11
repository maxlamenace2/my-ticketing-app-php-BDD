<?php
    session_start();

    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php");
        exit();
    }
    $user_id = $_SESSION['user_id'];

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

 
    $sql = "SELECT t.*, p.name as project_name, p.id as project_id, u.username as assignee_name
            FROM tickets t
            LEFT JOIN project_ticket pt ON t.id = pt.ticket_id
            LEFT JOIN projects p ON pt.project_id = p.id
            LEFT JOIN users u ON t.assigned_to = u.id
            JOIN project_account pa ON p.id = pa.project_id
            WHERE t.id = :id AND pa.account_id = :user_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ":id" => $_GET["id"],
        ":user_id" => $user_id
    ]);
    
    $ticket = $stmt->fetch();

    if (!$ticket) {
        die("Ce ticket est introuvable ou vous n'avez pas l'autorisation d'y accéder.");
    }

    
    $sqlTeam = "SELECT u.id, u.username 
                FROM users u
                JOIN project_user pu ON u.id = pu.user_id
                WHERE pu.project_id = :project_id";
    $stmtTeam = $pdo->prepare($sqlTeam);
    $stmtTeam->execute([":project_id" => $ticket["project_id"]]);
    $teamMembers = $stmtTeam->fetchAll();

    $statusList = ['Nouveau', 'En cours', 'Closed', 'En attente client', 'Terminé', 'À valider (client)', 'Validé', 'Refusé'];

    //time
    $minutes = (int)$ticket['time_spent'];
    $hoursStr = floor($minutes / 60) > 0 ? floor($minutes / 60) . "h " : "";
    $minsStr = ($minutes % 60) > 0 ? ($minutes % 60) . "m" : "";
    $formattedTime = ($hoursStr . $minsStr) !== "" ? ($hoursStr . $minsStr) : "0m";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/ticket-detail.css">
    <title>Ticket Detail</title>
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
                    <li><a href="ticket-detail.php?id=<?= $ticket['id'] ?>" class="active">Ticket Detail</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="../index.php">Logout</a></li>
                </ul>
            </nav>
        </aside>

        <main class="ticket-detail-main">
            <div class="ticket-detail-header">
                <h1>Ticket Overview</h1>
                <a href="project-detail.php?id=<?= $ticket['project_id'] ?>" class="back-btn">← Back to Project</a>
            </div>

            <section class="ticket-detail-section">

                <div class="detail-row ticket-detail-section-title">
                    <div class="info-group">
                        <span class="label">Title</span>
                        <span class="value"><?= htmlspecialchars($ticket['title']) ?></span>
                    </div>
                    <button class="edit-btn" onclick="openEditModal()">Edit</button>
                </div>

                <div class="detail-row ticket-detail-section-associated-project">
                    <div class="info-group">
                        <span class="label">Associated Project</span>
                        <span class="value"><?= htmlspecialchars($ticket['project_name']) ?></span>
                    </div>
                </div>

                <div class="detail-row ticket-detail-section-status">
                    <div class="info-group">
                        <span class="label">Status</span>
                        <span class="value status-badge"><?= htmlspecialchars($ticket['status']) ?></span>
                    </div>
                    <button class="edit-btn" onclick="openEditModal()">Edit</button>
                </div>

                <div class="detail-row ticket-detail-section-priority">
                    <div class="info-group">
                        <span class="label">Priority</span>
                        <span class="value"><?= htmlspecialchars($ticket['priority']) ?></span>
                    </div>
                    <button class="edit-btn" onclick="openEditModal()">Edit</button>
                </div>

                <div class="detail-row ticket-detail-section-billing-type">
                    <div class="info-group">
                        <span class="label">Billing Type</span>
                        <span class="value"><?= ($ticket['billing_type'] == 'included') ? 'Inclus / Gratuit' : 'Facturable / Payant' ?></span>
                    </div>
                    <button class="edit-btn" onclick="openEditModal()">Edit</button>
                </div> 

                <div class="detail-row ticket-detail-section-time-spent">
                    <div class="info-group">
                        <span class="label">Time Spent</span>
                        <span class="value"><?= $formattedTime ?></span>
                    </div>
                    <button class="edit-btn" onclick="openEditModal()">Edit</button>
                </div>

                <div class="detail-row ticket-detail-section-description">
                    <div class="info-group">
                        <span class="label">Description</span>
                        <p class="value description-text"><?= nl2br(htmlspecialchars($ticket['description'])) ?></p>
                    </div>
                    <button class="edit-btn" onclick="openEditModal()" >Edit</button>
                </div>

                <div class="detail-row ticket-detail-section-collaborators">
                    <div class="info-group">
                        <span class="label">Assigned To (comma Separated)</span>
                        <div class="collaborators-list">
                            <span class="value"><?= htmlspecialchars($ticket['assignee_name'] ?? 'Non assigné') ?></span>
                        </div>
                    </div>
                    <button class="edit-btn" onclick="openEditModal()" >Edit</button>
                </div>
                            
            </section>       
        </main>
    </div>

    <div id="ticketEditModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeEditModal()">&times;</span>
            <h2 class="ticketModal-title">Edit Ticket</h2>

            <form action="ticket-detail_update.php" method="POST">
                <input type="hidden" name="ticket_id" value="<?= $ticket['id'] ?>">

                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" value="<?= htmlspecialchars($ticket['title']) ?>" required>
                </div>

                <div style="display: flex; gap: 15px;">
                    <div class="form-group" style="flex: 1;">
                        <label>Status</label>
                        <select name="status">
                            <?php foreach ($statusList as $statusOption): ?>
                                <option value="<?= $statusOption ?>" <?= ($ticket['status'] == $statusOption) ? 'selected' : '' ?>>
                                    <?= $statusOption ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="flex: 1;">
                        <label>Priority</label>
                        <select name="priority">
                            <option value="low" <?= ($ticket['priority'] == 'low') ? 'selected' : '' ?>>Low</option>
                            <option value="medium" <?= ($ticket['priority'] == 'medium') ? 'selected' : '' ?>>Medium</option>
                            <option value="high" <?= ($ticket['priority'] == 'high') ? 'selected' : '' ?>>High</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 15px;">
                    <div class="form-group" style="flex: 1;">
                        <label>Billing Type</label>
                        <select name="billing_type">
                            <option value="included" <?= ($ticket['billing_type'] == 'included') ? 'selected' : '' ?>>Inclus / Gratuit</option>
                            <option value="billable" <?= ($ticket['billing_type'] == 'billable') ? 'selected' : '' ?>>Facturable / Payant</option>
                        </select>
                    </div>

                    <div class="form-group" style="flex: 1;">
                        <label>Real Time Spent (ex: 2h 30m)</label>
                        <input type="text" name="time_spent" value="<?= $formattedTime ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4"><?= htmlspecialchars($ticket['description']) ?></textarea>
                </div>

                <div class="form-group">
                    <label>Assigned To</label>
                    <select name="assigned_to">
                        <option value="">-- Non assigné --</option>
                        <?php foreach ($teamMembers as $member): ?>
                            <option value="<?= $member['id'] ?>" <?= ($ticket['assigned_to'] == $member['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($member['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="submit-btn">Save Changes</button>
            </form>
        </div>
    </div>

    
    
    <script src="../assets/js/script.js"></script>
    <script src="../assets/js/ticket-detail.js"></script>
    
</body>
</html>