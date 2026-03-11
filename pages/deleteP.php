<?php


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

    if (isset($_GET["delete"])) {

        $sql = "DELETE FROM projects WHERE id = :id";// l'id du projet a sup est dans le liens de la page
        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":id" => $_GET["delete"] // on l'obtient ici
        ]);
    }

    header("Location: projects-list.php");
    exit();
?>