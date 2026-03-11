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
        
        $project_id = $_POST['project_id'];

        //sécu project ? user ?
        $sqlCheck = "SELECT * FROM project_account WHERE project_id = :project_id AND account_id = :user_id";
        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->execute([
            ":project_id" => $project_id,
            ":user_id" => $user_id
        ]);

        if (!$stmtCheck->fetch()) {
            die("Action non autorisée : Vous n'êtes pas propriétaire de ce projet.");
        }

        
        $sql = "UPDATE projects SET 
                    name = :name, 
                    description = :description, 
                    hours_spent = :hours_spent, 
                    hours_budget = :hours_budget 
                WHERE id = :id";
                
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ":name"         => $_POST["project_name"],
            ":description"  => $_POST["project_description"],
            ":hours_spent"  => empty($_POST["hours_spent"]) ? 0 : $_POST["hours_spent"],
            ":hours_budget" => empty($_POST["hours_budget"]) ? 0 : $_POST["hours_budget"],
            ":id"           => $project_id
        ]);


        //COLLABORATEURS 
        // On supprime les anciens liens
        $sqlDelete = "DELETE FROM project_user WHERE project_id = :project_id";
        $stmtDelete = $pdo->prepare($sqlDelete);
        $stmtDelete->execute([":project_id" => $project_id]);

        // On insère les nouveaux colab
        if (!empty($_POST["collaborateurs"])) {
            $collaborators = explode(",", $_POST["collaborateurs"]); 

            foreach ($collaborators as $member_name) {
                $member_name = trim($member_name); 
                
                if (empty($member_name)) continue; 

                // create user
                $sqlUser = "INSERT INTO users (username) VALUES (:username)";
                $stmtUser = $pdo->prepare($sqlUser);
                $stmtUser->execute([":username" => $member_name]);
                
                $new_user_id = $pdo->lastInsertId(); 

                // link
                $sqlLink = "INSERT INTO project_user (project_id, user_id) VALUES (:pid, :uid)";
                $stmtLink = $pdo->prepare($sqlLink);
                $stmtLink->execute([
                    ":pid" => $project_id,
                    ":uid" => $new_user_id
                ]);
            }
        }

        header("Location: project-detail.php?id=" . $project_id);
        exit();
    }
?>