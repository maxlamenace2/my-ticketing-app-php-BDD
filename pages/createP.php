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

    //create P
    $sql = "INSERT INTO projects (name, description) VALUES (:name, :description)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ":name" => $_POST["project-name"],
        ":description" => $_POST["project-details"]
    ]);
    $new_project_id = $pdo->lastInsertId();

    //link P to user
    $sqlAccountLink = "INSERT INTO project_account (project_id, account_id) VALUES (:pid, :aid)";
    $stmtAccountLink = $pdo->prepare($sqlAccountLink);
    $stmtAccountLink->execute([
        ":pid" => $new_project_id,
        ":aid" => $user_id
    ]);

    if (!empty($_POST["project-client"])) {
        $client_name = trim($_POST["project-client"]);
        
        $sqlClient = "INSERT INTO client (nom_client) VALUES (:nom)";
        $stmtClient = $pdo->prepare($sqlClient);
        $stmtClient->execute([":nom" => $client_name]);
        $new_client_id = $pdo->lastInsertId(); 
        
        $sqlClientLink = "INSERT INTO project_client (project_id, client_id) VALUES (:pid, :cid)";
        $stmtClientLink = $pdo->prepare($sqlClientLink);
        $stmtClientLink->execute([":pid" => $new_project_id, ":cid" => $new_client_id]);
    }

    if (!empty($_POST["collaborators"])) {
        $collaborators = explode(",", $_POST["collaborators"]);
        foreach ($collaborators as $member_name) {
            $member_name = trim($member_name); 
            if (empty($member_name)) continue;

            $sqlUser = "INSERT INTO users (username) VALUES (:username)";
            $stmtUser = $pdo->prepare($sqlUser);
            $stmtUser->execute([":username" => $member_name]);
            $new_user_id = $pdo->lastInsertId(); 

            $sqlLink = "INSERT INTO project_user (project_id, user_id) VALUES (:pid, :uid)";
            $stmtLink = $pdo->prepare($sqlLink);
            $stmtLink->execute([":pid" => $new_project_id, ":uid" => $new_user_id]);
        }
    }

    header("Location: projects-list.php");
    exit();
}