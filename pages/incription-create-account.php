<?php
    session_start();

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

        if ($_POST['password'] !== $_POST['password_confirm']) {
            die("Erreur : Les mots de passe ne correspondent pas !");
        }

        $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $sql = "INSERT INTO account (nom, prenom, email, date_naissance, mdp) 
                VALUES (:nom, :prenom, :email, :date_naissance, :mdp)";
        $stmt = $pdo->prepare($sql);
        
        try {
            $stmt->execute([
                ":nom" => $_POST['lastname'],
                ":prenom" => $_POST['firstname'],
                ":email" => $_POST['email'],
                ":date_naissance" => $_POST['birthdate'],
                ":mdp" => $hashed_password
            ]);
            
            header("Location: ../index.php?success=1");
            exit();

        } catch (PDOException $e) {
            die("Erreur : Cet email est peut-être déjà utilisé.");
        }
    }
?>