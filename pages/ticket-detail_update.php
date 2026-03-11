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

    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['ticket_id'])) {

        $ticket_id = $_POST['ticket_id'];

        //secu
        $sqlCheck = "SELECT pt.project_id 
                    FROM project_ticket pt 
                    JOIN project_account pa ON pt.project_id = pa.project_id 
                    WHERE pt.ticket_id = :tid AND pa.account_id = :uid";
        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->execute([':tid' => $ticket_id, ':uid' => $user_id]);
        
        if (!$stmtCheck->fetch()) {
            die("Action non autorisée : Ce ticket n'appartient pas à vos projets.");
        }

        // time
        $real_time_raw = trim($_POST["time_spent"]);
        $time_spent_minutes = 0;
        if (preg_match('/(?:(\d+)h)?\s*(?:(\d+)m)?/', $real_time_raw, $matches)) {
            $hours = isset($matches[1]) && $matches[1] !== '' ? (int)$matches[1] : 0;
            $minutes = isset($matches[2]) && $matches[2] !== '' ? (int)$matches[2] : 0;
            $time_spent_minutes = ($hours * 60) + $minutes;
        }


        $assigned_to = !empty($_POST["assigned_to"]) ? $_POST["assigned_to"] : null;

        //update
        $sql = "UPDATE tickets SET 
                    title = :title, 
                    description = :description, 
                    status = :status, 
                    priority = :priority, 
                    time_spent = :time_spent, 
                    billing_type = :billing_type, 
                    assigned_to = :assigned_to
                WHERE id = :id";
                
        $stmt = $pdo->prepare($sql);
        
        $stmt->execute([
            ":title"        => $_POST["title"],
            ":description"  => $_POST["description"],
            ":status"       => $_POST["status"],
            ":priority"     => $_POST["priority"],
            ":time_spent"   => $time_spent_minutes,
            ":billing_type" => $_POST["billing_type"],
            ":assigned_to"  => $assigned_to,
            ":id"           => $ticket_id
        ]);

        header("Location: ticket-detail.php?id=" . $ticket_id);
        exit();
    }
?>