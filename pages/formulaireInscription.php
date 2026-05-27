<?php
session_start();
$statut = "error";
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!empty($_POST['username']) && !empty($_POST['password']) && !empty($_POST['confirmPassword']) && !empty($_POST['email'])) {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $confirmPassword = trim($_POST['confirmPassword']);
        $email = trim($_POST['email']);

        if ($password !== $confirmPassword) {
            $message = "Les mots de passe ne correspondent pas.";
            $statut = "error";
        } else {
            // Envoi des données à l'API
            $url = "https://devhlop.fr/apiVoituresJap/api/api.php";
            $data = array(
                'request'  => 'formulaireInscription',
                'username' => $username,
                'email'    => $email,
                'password' => $password
            );

            $options = array(
                'http' => array(
                    'method'  => 'POST',
                    'header'  => "Content-Type: application/json\r\n",
                    'content' => json_encode($data),
                    'timeout' => 5
                )
            );

            $context = stream_context_create($options);
            $result = @file_get_contents($url, false, $context);

            if ($result === false) {
                $statut = "error";
                $message = "Erreur technique : impossible de contacter l'API.";
            } else {
                $response = json_decode($result, true);

                if (isset($response['success']) && $response['success']) {
                    $statut = "success";
                    $message = "Inscription réussie. Redirection vers la page de connexion.";
                    header("refresh:3;url=$url");
                } else {
                    $statut = "error";
                    $message = $response['message'] ?? "Erreur lors de l'inscription.";
                }
            }
        }
    } else {
        $message = "Tous les champs sont requis.";
        $statut = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription</title>
    <link rel="stylesheet" href="includes/style.css">
</head>
<body>
    <div class="container">
        <h2>Inscription</h2>
        
        <?php if (!empty($message)) { ?>
            <p class="<?= $statut ?>"><?= htmlspecialchars($message) ?></p>
        <?php } ?>

        <form action="formulaireInscription.php" method="POST">
            <label for="username">Nom d'utilisateur :</label>
            <input type="text" id="username" name="username" required>

            <label for="email">Email :</label>
            <input type="email" id="email" name="email" required>

            <label for="password">Mot de passe :</label>
            <input type="password" id="password" name="password" required>

            <label for="confirmPassword">Confirmez le mot de passe :</label>
            <input type="password" id="confirmPassword" name="confirmPassword" required>

            <button type="submit">S'inscrire</button>
        </form>

    </div>
</body>
</html>
