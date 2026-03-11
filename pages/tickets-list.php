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

    $currentFilter = isset($_GET['filter']) ? $_GET['filter'] : 'All';

    //Récup des tickets 
    $sqlTickets = "SELECT t.id, t.title, t.description, t.status, t.priority, u.username as assignee, p.name as project_name
                FROM tickets t
                JOIN project_ticket pt ON t.id = pt.ticket_id
                JOIN projects p ON pt.project_id = p.id
                JOIN project_account pa ON p.id = pa.project_id
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE pa.account_id = :user_id";

    if ($currentFilter !== 'All') {
        $sqlTickets .= " AND t.priority = :priority"; 
    }

    $stmtTickets = $pdo->prepare($sqlTickets);

    $params = [':user_id' => $user_id];
    if ($currentFilter !== 'All') {
        $params[':priority'] = $currentFilter;
    }
    $stmtTickets->execute($params);

    $tickets = $stmtTickets->fetchAll();

    $statusList = ['Nouveau', 'En cours', 'Closed', 'En attente client', 'Terminé', 'À valider (client)', 'Validé', 'Refusé'];

    // Récup projet modal
    $sqlAllProjects = "SELECT p.id, p.name FROM projects p
                    JOIN project_account pa ON p.id = pa.project_id
                    WHERE pa.account_id = :user_id";
    $stmtAllProjects = $pdo->prepare($sqlAllProjects);
    $stmtAllProjects->execute([':user_id' => $user_id]);
    $allProjects = $stmtAllProjects->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/ticket-list.css">
    <title>Ticket list</title>
</head>
<body class="dashboard-page">

    <header class="header">
        <div class="brand-logo">
            <img src="../assets/img/logo_b.png" alt="Logo MyTicket">
        </div>

        <div class="header-controls">
            <a href="my-account.php" class="icon-link"><img src="../assets/img/account_logo.png" alt="Mon Compte"></a>
            <a href="parametre.php" class="icon-link"><img src="../assets/img/parametre_logo.png" alt="Paramètres"></a>
            <button class="menu-toggle" id="mobile-menu-btn"><span></span><span></span><span></span></button>
        </div>
    </header>

    <div class="app-container">
        <aside class="sidebar">
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="projects-list.php">Projects</a></li>
                    <li><a href="tickets-list.php" class="active" >Tickets</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="../index.php">Logout</a></li>
                </ul>
            </nav>
        </aside>

        <main class="projects-list-main">
            <section class = "my-tickets-list">
                <div class="ticket-list-header">
                    <h1 class="projects-list-title">Ticket List</h1>
                    <a href="#" id="openTicketModalBtn" class="projects-list-create-btn">New ticket</a>
                </div>

                <div class="above-ticket-table">
                    <h2>Tickets for all project</h2>
                    <h2 class="filtre">filtre :</h2>
                    <a href="?filter=high" class="btn-filtre-priority priority-high">High</a>
                    <a href="?filter=medium" class="btn-filtre-priority priority-medium">Medium</a>
                    <a href="?filter=low" class="btn-filtre-priority priority-low">Low</a>
                    <a href="?filter=All" class="btn-filtre-priority priority-All">All</a>
                </div>
                
                <table id="content" class="ticket-table-list">
                    <thead>
                        <tr>
                            <th>Project name</th>
                            <th>Title</th> 
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Assigned To</th>
                            <th>Open</th>
                            <th>Remove</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td><?= htmlspecialchars($ticket['project_name'] ?? 'Aucun projet') ?></td>
                                <td><?= htmlspecialchars($ticket['title']) ?></td>
                                <td>
                                    <select class="status-select">
                                        <?php foreach ($statusList as $statusOption): ?>
                                            <?php $isSelected = ($ticket['status'] === $statusOption) ? 'selected' : ''; ?>
                                            <option value="<?= htmlspecialchars($statusOption) ?>" <?= $isSelected ?>>
                                                <?= htmlspecialchars($statusOption) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="status"><?= htmlspecialchars($ticket['priority']) ?></td>
                                <td><?= htmlspecialchars($ticket['assignee'] ?? 'Non assigné') ?></td>
                                
                                <td>
                                    <a href="ticket-detail.php?id=<?= $ticket['id'] ?>">
                                        <button class="ticket-open_btn">Open</button>
                                    </a>
                                </td>

                                <td>
                                    <a href="tickets-list_delete.php?delete=<?= $ticket['id'] ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce ticket ?');">
                                        <button class="ticket-remove_btn">Remove</button>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="7" class = "filterEmptyT">
                                    Aucun ticket trouvé avec ce filtre.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <div id="ticketModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            
            <h2>Create a new Ticket</h2>

            <form class="ticket-create-form" action="tickets-list_createT.php" method="POST">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="project-select">Associated Project <span style="color:red">*</span></label>
                        <select id="project-select" name="project_id" required>
                            <option value="">-- Select a Project --</option>
                            <?php foreach ($allProjects as $proj): ?>
                                <option value="<?= $proj['id'] ?>"><?= htmlspecialchars($proj['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="ticketName">Title <span style="color:red">*</span></label>
                    <input id="ticketName" type="text" name="title" placeholder="Enter ticket title" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="ticket-status">Status</label>
                        <select id="ticket-status" name="status">
                            <?php foreach ($statusList as $statusOption): ?>
                                <option value="<?= htmlspecialchars($statusOption) ?>"><?= htmlspecialchars($statusOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="ticket-priority">Priority</label>
                        <select id="ticket-priority" name="priority">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="ticket-type">Billing Type</label>
                        <select id="ticket-type" name="billing_type">
                            <option value="included">Inclus / Gratuit</option>
                            <option value="billable">Facturable / Payant</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="real-time">Real Time Spent</label>
                        <input id="ticketTime" type="text" name="time_spent" placeholder="Ex: 2h 30m">
                    </div>
                </div>

                <div class="form-group">
                    <label for="ticket-details">Description</label>
                    <textarea id="ticket-details" name="description" placeholder="Describe the details..."></textarea>
                </div>

                <div class="form-btn-container">
                    <button type="submit" class="submit-btn" >Create Ticket</button>
                </div>
            </form>

        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script src="../assets/js/ticket-list.js"></script>
</body>
</html>