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

        $email = $_POST['email'];
        $mdp_saisi = $_POST['password'];

        // find user with email
        $sql = "SELECT * FROM account WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([":email" => $email]);
        $account = $stmt->fetch();

        
        if ($account && password_verify($mdp_saisi, $account['mdp'])) {
            
            //on garde les info session
            $_SESSION['user_id'] = $account['id'];
            $_SESSION['user_prenom'] = $account['prenom'];
            $_SESSION['user_nom'] = $account['nom'];
            $_SESSION['user_email'] = $account['email'];
            $_SESSION['user_created'] = $account['created_at'];


            header("Location: dashboard.php");
            exit();
        } else {
            header("Location: ../index.php?error=1");
            exit();        
        }
    }
?>