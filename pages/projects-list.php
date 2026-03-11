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

    //project user
    $sql = "SELECT p.id, p.name, p.description, 
                MAX(c.nom_client) as client_name,
                GROUP_CONCAT(DISTINCT u.username SEPARATOR ',') as team_string
            FROM projects p
            JOIN project_account pa ON p.id = pa.project_id
            LEFT JOIN project_user pu ON p.id = pu.project_id
            LEFT JOIN users u ON pu.user_id = u.id
            LEFT JOIN project_client pc ON p.id = pc.project_id
            LEFT JOIN client c ON pc.client_id = c.id_client
            WHERE pa.account_id = :user_id
            GROUP BY p.id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);
    $projects = $stmt->fetchAll();

    foreach ($projects as $key => $project) {
        if ($project['team_string']) {
            $projects[$key]['team'] = explode(",", $project['team_string']);
        } else {
            $projects[$key]['team'] = []; 
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/projects-list.css">
    <title>Projects List</title>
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
                    <li><a href="projects-list.php" class="active">Projects</a></li>
                    <li><a href="tickets-list.php">Tickets</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="../index.php">Logout</a></li>
                </ul>
            </nav>
        </aside>

        <main class="projects-list-main">
            <section class="projects-list-section">
                
                <div class="projects-list-header">
                    <h1 class="projects-list-title">Projects List</h1>
                    <a href="#" id="openModalBtn" class="projects-list-create-btn">+ Create New Project</a>
                </div>

                <div class="table-container">
                    <table class="ticket-table">
                        <thead>
                            <tr>
                                <th>Project Name</th>
                                <th>Client</th>
                                <th>Description</th>
                                <th>Team</th>
                                <th class="center btnOpen">Open Project</th>
                                <th class="center btnRemove">Delete Project</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projects as $project): ?>
                                <tr>
                                    <td><?= htmlspecialchars($project['name']) ?></td>
                                    <td>
                                        <span style="font-weight: 600; color: #2D5BFF;">
                                            <?= htmlspecialchars($project['client_name'] ?? 'No client') ?>
                                        </span>
                                    </td>
                                    <td><p><?= htmlspecialchars($project['description']) ?></p></td>
                                    <td>
                                        <?php foreach ($project['team'] as $member): ?>
                                            <span class="collaborator-badge"><?= htmlspecialchars($member) ?></span>
                                        <?php endforeach; ?>
                                    </td>
                                    <td class="center"> 
                                        <a href="project-detail.php?id=<?= $project['id'] ?>" class="project-open_btn">Open</a>
                                    </td>
                                    <td class="center"> 
                                        <a href="deleteP.php?delete=<?= $project["id"]; ?>" class="project-remove_btn">Remove</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </section>
        </main>
    </div>

    <div id="projectModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            
            <h2 class="create-project-title">Create a new Project</h2>
            
            <form id="projects-create-form" class="project-create-form" action="createP.php" method="post">
                <div class="form-name">
                    <label for="projectName">Project Name:</label>
                    <input id="projectName" type="text" name="project-name" required>
                    <div id="project-name-error-void" class="error-text hidden">Le nom du projet est obligatoire.</div>   
                </div>

                <div class="form-name" style="margin-top: 15px;">
                    <label for="projectClient">Client Name (Optional):</label>
                    <input id="projectClient" type="text" name="project-client" placeholder="Ex: Google, Amazon...">
                </div>

                <div class="form-details" style="margin-top: 15px;">
                    <label for="projectDetail">Project Details:</label>
                    <textarea id="projectDetail" name="project-details" required></textarea>
                    <div id="project-detail-error-void" class="error-text hidden">Le detail du projet est obligatoire</div>
                </div>

                <div class="form-collaborators" style="margin-top: 15px;">
                    <label for="projectCollaborators">Collaborators (comma separated):</label>
                    <input id="projectCollaborators" type="text" name="collaborators" placeholder="Jean, Marie...">
                    <div id="project-collaborators-error-void" class="error-text hidden">Les collaborateurs sont obligatoires</div>
                </div>
                
                <button type="submit" style="margin-top: 20px;">Create Project</button>
            </form>
            
            <div id="success" class="success hidden">
                <h4>Project created</h4>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script src="../assets/js/project_list.js"></script>

</body>
</html>