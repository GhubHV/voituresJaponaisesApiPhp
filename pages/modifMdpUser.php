<?php
session_start();
$statut = "error";
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['modifierMdp']) && isset($_POST['newPassword']) && isset($_POST['confirmPassword'])) {
        $newPassword = trim($_POST['newPassword']);
        $confirmPassword = trim($_POST['confirmPassword']);

        if (empty($newPassword) || empty($confirmPassword)) {
            $message = "Les nouveaux mots de passe sont requis : la page ne peut pas s'afficher";
            $statut = "error";
        } elseif ($newPassword !== $confirmPassword) {
            $message = "Les nouveaux mots de passe sont différents : la page ne peut pas s'afficher";
            $statut = "error";
        } else {
            if (!isset($_POST['codeRecovery']) || empty($_POST['codeRecovery'])) {
                $message = "Le code de récupération est requis : la page ne peut pas s'afficher";
                $statut = "error";
            } else {
                // URL de l'API
                $url = "https://devhlop.fr/apiVoituresJap/api/api.php";
    
                // Préparation des données (avec hash sécurisé)
                $data = array(
                    'request' => 'modifMdpUser',
                    'codeRecovery' => $_POST['codeRecovery'],
                    'mdp' => $newPassword
                );
    
                // Création du contexte pour l'envoi de la requête
                $options = array(
                    'http' => array(
                        'method'  => 'POST',
                        'header'  => "Content-Type: application/json\r\n",
                        'content' => json_encode($data),
                        'timeout' => 5  // Timeout pour éviter les blocages
                    )
                );
    
                $context = stream_context_create($options);
                $result = @file_get_contents($url, false, $context);
    
                // Vérification de la réponse API
                if ($result === false) {
                    $statut = "error";
                    $message = "Erreur technique : impossible de contacter l'API.";
                } else {
                    $response = json_decode($result);
    
                    if (isset($response->success) && $response->success) {
                        $statut = "success";
                        $message = "Le mot de passe a été mis à jour avec succès.";
                    } else {
                        $statut = "error";
                        $message = $response->message ?? "Erreur technique : impossible de mettre à jour le mot de passe.";
                    }
                }
            }
        }
    } else {
        // appel à l'api pour mettre à jour le mot de passe
        // $url = "https://devhlop.fr/apiVoituresJap/api/api.php";
        // $data = array('request' => 'modifMdpUser', 'codeRecovery' => $_SESSION['codeRecovery'], 'mdp' => $newPassword);

        // $options = array(
        //     'http' => array(
        //         'method'  => 'POST',
        //         'header'  => 'Content-type: application/x-www-form-urlencoded',
        //         'content' => http_build_query($data)
        //     )
        // );

        // $context  = stream_context_create($options);
        // $result = json_decode(file_get_contents($url, false, $context));

        // if ($result->success) {
        //     $statut = "success";
        //     $message = "Les mots de passe ont été mis à jour avec succès";
        // } else {
        //     $statut = "error";
        //     $message = "Erreur technique : impossible de mettre à jour le mot de passe";
        // }
        // $message = "Les nouveaux mots de passe sont requis : la page ne peut pas s'afficher";
        // $statut = "error";

        // Vérifier que la session contient bien le codeRecovery
        
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_GET['codeRecovery'])) {
        $message = "Le code de récupération est requis : la page ne peut pas s'afficher";
        $statut = "error";
    } else {
        $codeRecovery = trim($_GET['codeRecovery']);

        if (empty($codeRecovery)) {
            $message = "Le code de récupération est vide : la page ne peut pas s'afficher";
            $statut = "error";
        } else {
            $apiUrl = "https://devhlop.fr/apiVoituresJap/api/api.php";
            $data = ['request' => 'getUserFromCodeRecovery', 'codeRecovery' => $codeRecovery];

            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

            $response = curl_exec($ch);

            if ($response === false) {
                $message = "Erreur cURL : " . curl_error($ch);
                $statut = "error";
            } else {
                $responseData = json_decode($response, true);

                // echo json_encode($responseData, JSON_UNESCAPED_UNICODE);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    $message = "Erreur de décodage JSON : " . json_last_error_msg();
                    $statut = "error";
                } elseif (!isset($responseData['success']) || !$responseData['success']) {
                    $message = "Utilisateur inconnu : la page ne peut pas s'afficher";
                    $statut = "error";
                } else {
                    $statut = "afficherFormulaire";
                    $user = $responseData['user'];
                }
            }

            curl_close($ch);
        }
    }
} else {
    $message = "Méthode de requête invalide";
    $statut = "error";
}

switch ($statut) {
    case "error":
        echo json_encode(['statut' => $statut, 'message' => $message], JSON_UNESCAPED_UNICODE);
        break;
    case "success":
        echo json_encode(['statut' => $statut, 'message' => $message], JSON_UNESCAPED_UNICODE);
        break;

    case "afficherFormulaire":
?>
        <!DOCTYPE html>
        <html lang="fr">

        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Réinitialisation du mot de passe</title>
            <link rel="stylesheet" href="includes/style.css">
        </head>

        <body>
            <div class="container">
                <h2>Réinitialisation du mot de passe</h2>
                <p>Bonjour, <strong><?= htmlspecialchars($user['email']) ?></strong>, veuillez entrer votre nouveau mot de passe.</p>

                <form action="modifMdpUser.php" method="POST">
                    <input type="hidden" name="codeRecovery" value="<?= htmlspecialchars($codeRecovery) ?>">

                    <label for="newPassword">Nouveau mot de passe :</label>
                    <input type="password" id="newPassword" name="newPassword" required placeholder="Nouveau mot de passe">

                    <label for="confirmPassword">Confirmez le mot de passe :</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" required placeholder="Confirmez le mot de passe">

                    <input type="submit" name="modifierMdp" value="Modifier le mot de passe" />
                </form>
            </div>
        </body>

        </html>
<?php
        break;
}
?>