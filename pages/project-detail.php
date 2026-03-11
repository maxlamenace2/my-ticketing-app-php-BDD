<?php
    require_once __DIR__ . "/../assets/classes/TicketService.php";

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

    //secu
    $sql = "SELECT p.* FROM projects p
            JOIN project_account pa ON p.id = pa.project_id
            WHERE p.id = :id AND pa.account_id = :user_id";
    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":id" => $_GET["id"],
        ":user_id" => $user_id
    ]);

    $project = $stmt->fetch();

    if (!$project) {
        die("Ce projet est introuvable ou vous n'avez pas l'autorisation d'y accéder.");
    }

    //colab
    $sqlTeam = "SELECT u.id, u.username 
                FROM users u
                JOIN project_user pu ON u.id = pu.user_id
                WHERE pu.project_id = :id";

    $stmtTeam = $pdo->prepare($sqlTeam);
    $stmtTeam->execute([":id" => $_GET["id"]]);
    $teamMembers = $stmtTeam->fetchAll();

    $statusList = ['Nouveau', 'En cours', 'Closed', 'En attente client', 'Terminé', 'À valider (client)', 'Validé', 'Refusé'];


    $currentFilter = isset($_GET['filter']) ? $_GET['filter'] : 'All';

    $sqlTickets = "SELECT t.id, t.title, t.description, t.status, t.priority, u.username as assignee
                FROM tickets t
                JOIN project_ticket pt ON t.id = pt.ticket_id
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE pt.project_id = :project_id";

    if ($currentFilter !== 'All') {
        $sqlTickets .= " AND t.priority = :priority";
    }

    $stmtTickets = $pdo->prepare($sqlTickets);

    // On prépare les paramètres
    $params = [":project_id" => $_GET["id"]];
    if ($currentFilter !== 'All') {
        $params[":priority"] = $currentFilter;
    }

    $stmtTickets->execute($params);
    $tickets = $stmtTickets->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/project-detail.css">
    <title>projet detail</title>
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
                    <li><a href="projects-details.php" class="active">Project Details</a></li>
                    <li><a href="tickets-list.php">Tickets</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="../index.php">Logout</a></li>
                </ul>
            </nav>
        </aside>


        <main>
            <section class="my-project-info">
                <div class="my-project-info-container-1">
                    <div class=" editable1 my-project-info-container-1-name">
                        <h1>Nom</h1>
                        <h1 class="editable"><?= htmlspecialchars($project['name']) ?></h1>
                    </div>

                    <div class=" editable1 my-project-info-container-1-details">
                        <h1>Détails : </h1>
                        <p class="editable"><?= htmlspecialchars($project['description']) ?></p>
                    </div>
                    <div class="my-project-info-container-1-colaborators">
                        <h1>Colaborateurs :</h1>
                        <div class="collab-container">
                            <?php foreach ($teamMembers as $index => $member): ?>
                                <span class="cololaborators-list"><?= htmlspecialchars($member['username']) ?></span><?= $index < count($teamMembers) - 1 ? ',' : '' ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class=" editable1 my-project-info-container-1-hours">
                        <h1>hour Spend</h1>
                        <h1 class="editable"><?= htmlspecialchars($project['hours_spent']) ?>h/<?= htmlspecialchars($project['hours_budget']) ?></h1>
                    </div>
                </div>

                <div class="my-project-info-container-2">
                    <div>
                        <button id="openProjectModalBtn" class="my-project-info-button-edit"> Edit projet </button>
                    </div>
                </div>
            </section>
            <section class="my-project-info-2">
                <div class="my-project-info-container-3">
                    <div class="my-project-info-container-2-contract">
                        <button id="btn-download" class="my-project-info-button" disabled>Download Contract</button>

                        <button id="btn-upload" class="my-project-info-button">Upload Contract</button>

                        <input type="file" id="real-file-input" style="display: none;">

                        <span id="file-name-display" class="file-name"></span>
                    </div>
                </div>
            </section>


            <section class="my-project-tickets">
                <div class="projects-list-header">
                    <h1 class="projects-list-title">Ticket List</h1>
                    <!--<a href="ticket-create.php" class="projects-list-create-btn">New ticket</a>-->
                    <a href="#" id="openTicketModalBtn" class="projects-list-create-btn">New ticket</a>



                </div>
                <div class="above-ticket-table">
                    <h2>Tickets for all project</h2>
                    <h2 class="filtre">filtre :</h2>
                    <a href="?id=<?= $project['id'] ?>&filter=High" class="btn-filtre-priority priority-high">High</a>
                    <a href="?id=<?= $project['id'] ?>&filter=Medium" class="btn-filtre-priority priority-medium">Medium</a>
                    <a href="?id=<?= $project['id'] ?>&filter=Low" class="btn-filtre-priority priority-low">Low</a>
                    <a href="?id=<?= $project['id'] ?>&filter=All" class="btn-filtre-priority priority-All">All</a>
                    <!-- le & pour ajouter le filtre par dessus l'id et concervé l'id du projet quand on utilise des filtre)-->
                </div>
                <table id="content" class="ticket-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Description</th>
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
                                <td><?= htmlspecialchars($ticket['title']) ?></td>
                                <td><?= htmlspecialchars($ticket['description']) ?></td>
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
                                    <a href="ticket-detail.php?id=<?= $ticket['id'] ?>"><button class="project-open_btn">Open</button></a>
                                </td>
                                <td>
                                    <a href="project-detail_deleteT.php?delete=<?= $ticket['id'] ?>&project_id=<?= $project['id'] ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce ticket ?');">
                                        <button class="project-remove_btn">Remove</button>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td class = "ticket_not_find" colspan="7">Aucun ticket trouvé pour ce filtre.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>


        </main>
    </div>



    <div id="ProjetModal" class="modal0">
        <div class="Project-modal-cotent">
            <span class="Project-modale-close-btn">&times;</span>

            <h2 class="Project-Modal-title">Modify the project</h2>

            <form id="project_modal_form" class="project-modal-modify-form" action="project-detail_updateP.php" method="POST">
            <input type="hidden" name="project_id" value="<?= $project['id'] ?>">

            <div class="form-group0">
                <label>Nom du projet</label>
                <input type="text" name="project_name" value="<?= htmlspecialchars($project['name']) ?>" required>
            </div>

            <div class="form-group0">
                <label>Détails</label>
                <textarea name="project_description" rows="4"><?= htmlspecialchars($project['description']) ?></textarea>
            </div>

            <!--<div class="form-group0">
                <label>Collaborateurs (séparés par des virgules)</label>
                <input type="text" name="collaborateurs" placeholder="Ex: Bob, Alice, Yoan">
                 ici rajoute le nom du coloborateur dasn la base de donnée comme au dessus pour name et description
            </div>-->

            <div class="form-group0">
                <label>Collaborateurs (séparés par des virgules)</label>
                <input type="text" name="collaborateurs" placeholder="Ex: Bob, Alice, Yoan" 
                    value="<?= htmlspecialchars(implode(', ', array_column($teamMembers, 'username'))) ?>">
            </div>

            <div class="form-row0">
                <div class="form-group0">
                    <label>Heures passées</label>
                    <input type="number" step="0.5" name="hours_spent" value="<?= $project['hours_spent'] ?>">
                </div>
                <div class="form-group0">
                    <label>Budget total (heures)</label>
                    <input type="number" name="hours_budget" value="<?= $project['hours_budget'] ?>">
                </div>
            </div>

            <button type="submit" class="project-submit-btn">Sauvegarder les modifications</button>

            <div id="success" class="success hidden">
                <h4>Project Update</h4>
            </div>
        </form>
        </div>
    </div>

    <!--ce modal ce decleche bien mais quand on clic sur le bouton le ticket crer ne se crer pas et s'affiche pas -->
    <div id="ticketModal" class="modal">
        <div class="modal-content">
            <span class="close-btn-ticket">&times;</span>

            <h2 class="ticketModal-title">Create a new Ticket</h2>

            <form id="tickets_create_form" class="ticket-create-form" action="project-detail_createT.php" method="POST">
                
                <input type="hidden" name="project_id" value="<?= $project['id'] ?>">

                <div class="form-group">
                    <label for="ticketName">Title</label>
                    <input id="ticketName" type="text" name="project-name" placeholder="Enter ticket title">
                    <div id="ticket-name-error-void" class="error-text hidden">Le titre du ticket est obligatoire</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="ticket-status">Status</label>
                        <select id="ticket-status" name="ticket-status">
                            <?php foreach ($statusList as $statusOption): ?>
                                <option value="<?= $statusOption ?>"><?= $statusOption ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="ticket-priority">Priority</label>
                        <select id="ticket-priority" name="ticket-priority">
                            <option value="">-- None --</option>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="ticket-type">Billing Type</label>
                        <select id="ticket-type" name="ticket-type">
                            <option value="included">Inclus / Gratuit</option>
                            <option value="billable">Facturable / Payant</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="real-time">Real Time Spent</label>
                        <input id="ticketTime" type="text" name="real-time" placeholder="Ex: 2h 30m">
                        <div id="ticket-time-error-void" class="error-text hidden">Les heures sont obligatoires</div>
                        <div id="ticket-time-error-format" class="error-text hidden">Mauvais format : Format demandé :
                            ..h ..m</div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="ticket-details">Description</label>
                    <textarea id="ticket-details" name="project-details"
                        placeholder="Describe the details..."></textarea>
                    <div id="ticket-description-error-void" class="error-text hidden">La Description est obligatoire
                    </div>
                </div>

                <div class="form-group">
                    <label for="ticketCollaborator">Assigned To (Collaborators)</label>
                    <select id="ticketCollaborator" name="assigned_to">
                        <option value="">-- Non assigné --</option>
                        <?php foreach ($teamMembers as $member): ?>
                            <option value="<?= $member['id'] ?>"><?= htmlspecialchars($member['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-btn-container">
                    <button type="submit" class="submit-btn">Create Ticket</button>
                </div>
            </form>

            <div id="success" class="success hidden">
                <h4>Ticket created</h4>
            </div>
        </div>
    </div>



    <script src="../assets/js/script.js"></script>
    <script src="../assets/js/project-detail.js"></script>
    <script>
        console.log("HERE 0 ");
    </script>

</body>

</html>