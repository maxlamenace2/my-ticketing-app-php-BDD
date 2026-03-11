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


    if (isset($_GET["delete"]) && isset($_GET["project_id"])) {
        
        $ticket_id = $_GET["delete"];
        $project_id = $_GET["project_id"];

        // secu ticket ? user ?
        $sqlCheck = "SELECT pt.project_id 
                    FROM project_ticket pt 
                    JOIN project_account pa ON pt.project_id = pa.project_id 
                    WHERE pt.ticket_id = :tid AND pa.account_id = :uid AND pt.project_id = :pid";
        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->execute([
            ':tid' => $ticket_id, 
            ':uid' => $user_id,
            ':pid' => $project_id
        ]);
        
        
        if ($stmtCheck->fetch()) {
            // sup link
            $sqlLink = "DELETE FROM project_ticket WHERE ticket_id = :tid";
            $stmtLink = $pdo->prepare($sqlLink);
            $stmtLink->execute([":tid" => $ticket_id]);

            // sup ticket
            $sql = "DELETE FROM tickets WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([":id" => $ticket_id]);
        }
        
        header("Location: project-detail.php?id=" . $project_id);
        exit();
        
    } else {
        header("Location: projects-list.php");
        exit();
    }
?>