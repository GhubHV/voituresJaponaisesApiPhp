<?php
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_GET['code'])) {
        die("Lien de validation invalide ou expiré.");
    }
    $token = trim($_GET['code'] ?? null);

    if (empty($token)) {
        die("Lien de validation invalide ou expiré.");
    }

    $apiUrl = "https://devhlop.fr/apiVoituresJap/api/api.php";
    $data = ['request' => 'validateInscription', 'code' => $token];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Traitement de la réponse de l'API
    if ($httpCode === 200) {
        $result = json_decode($response);

        if ($result && $result->success) {
            echo "✅" . ($result->message ?? "Votre compte a été validé avec succès.");
        } else {
            echo "❌ Erreur lors de la validation : " . ($result->message ?? "inconnue");
        }
    } else {
        echo "❌ Impossible de contacter l'API de validation (code $httpCode)";
    }
}