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

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $project_id = $_POST["project_id"];

        // secu projet ? user ?
        $stmtCheck = $pdo->prepare("SELECT * FROM project_account WHERE project_id = :pid AND account_id = :uid");
        $stmtCheck->execute([':pid' => $project_id, ':uid' => $user_id]);
        
        if (!$stmtCheck->fetch()) {
            die("Action non autorisée : Vous n'avez pas le droit d'ajouter un ticket à ce projet.");
        }

        //time
        $real_time_raw = trim($_POST["real-time"]);
        $time_spent_minutes = 0;
        if (preg_match('/(?:(\d+)h)?\s*(?:(\d+)m)?/', $real_time_raw, $matches)) {
            $hours = isset($matches[1]) && $matches[1] !== '' ? (int)$matches[1] : 0;
            $minutes = isset($matches[2]) && $matches[2] !== '' ? (int)$matches[2] : 0;
            $time_spent_minutes = ($hours * 60) + $minutes;
        }

        $assigned_to = !empty($_POST["assigned_to"]) ? $_POST["assigned_to"] : null;


        $sql = "INSERT INTO tickets (title, description, status, priority, time_spent, billing_type, assigned_to) 
                VALUES (:title, :description, :status, :priority, :time_spent, :billing_type, :assigned_to)";
        $stmt = $pdo->prepare($sql);
        
        $stmt->execute([
            ":title"        => $_POST["project-name"], 
            ":description"  => $_POST["project-details"], 
            ":status"       => $_POST["ticket-status"],
            ":priority"     => $_POST["ticket-priority"],
            ":time_spent"   => $time_spent_minutes,
            ":billing_type" => $_POST["ticket-type"],
            ":assigned_to"  => $assigned_to
        ]);

        $new_ticket_id = $pdo->lastInsertId();

        //link
        $sqlLink = "INSERT INTO project_ticket (project_id, ticket_id) VALUES (:pid, :tid)";
        $stmtLink = $pdo->prepare($sqlLink);
        $stmtLink->execute([
            ":pid" => $project_id,
            ":tid" => $new_ticket_id
        ]);

        header("Location: project-detail.php?id=" . $project_id);
        exit();
    }
?>