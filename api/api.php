<?php
// vérifications principales
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Origin, Content-Type, X-Auth-Token');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json');

// initialization
include_once('../core/initialize.php');

// vérifier s'il y a une erreur
if (isset($_GET['error'])) {
    http_response_code(404);
    echo json_encode(array('error' => $_GET['error']));
    exit();
}

// get the request method
$method = $_SERVER['REQUEST_METHOD'];

// check if the request method is not POST
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(array('error' => 'Method not allowed - only POST requests are allowed'));
    exit();
}

// get the request body
$data = json_decode(file_get_contents('php://input'));

// check if the request body is empty
if (empty($data)) {
    http_response_code(400);
    echo json_encode(array('error' => 'Invalid request body - empty'));
    exit();
}

// check if the request body is valid
if (!is_object($data)) {
    http_response_code(400);
    echo json_encode(array('error' => 'Invalid request body - not an object'));
    exit();
}

// travail de l'api

$results = new stdClass();
$results->method = $method;
date_default_timezone_set('Europe/Berlin');
$results->timestamp = date('Y-m-d H:i:s');

$user = new User($db);

switch ($data->request) {
    case 'requestConnexion':
        $results->user = $user->requestConnexion($data->email, $data->mdp);
        if ($results->user) {
            $results->user->tokenAccess = $user->generateTokenAccess($results->user);
            $results->success = true;
        } else {
            $results->success = false;
        }
        break;
    case 'sendMailRecovery':
        $resultMail = $user->sendMailRecovery($data->email);
        if ($resultMail->success) {
            $results->success = true;
            $results->message = $resultMail->message;
        } else {
            $results->success = false;
            $results->message = $resultMail->message;
        }
        break;
    // case 'sendMailConfirm':
    //     $resultMail = $user->sendMailConfirm($data->email);
    //     if ($resultMail->success) {
    //         $results->success = true;
    //         $results->message = $resultMail->message;
    //     } else {
    //         $results->success = false;
    //         $results->message = $resultMail->message;
    //     }
    //     break;
    case 'getUserFromCodeRecovery':
        // error_log("api.php : " . $results->timestamp." : codeRecovery: " . $data->codeRecovery);
        $results->user = $user->getUserFromCodeRecovery($data->codeRecovery);
        // error_log("api.php : " . $results->timestamp." : user: " . json_encode($results->user));
        if ($results->user) {
            $results->success = true;
        } else {
            $results->success = false;
        }
        // error_log("api.php : " . $results->timestamp." : success: " . $results->success);
        break;
    // case 'formulaireInscription':
    //     $results->user = $user->formulaireInscription($data->username, $data->email, $data->mdp);
    //     if ($results->user) {
    //         $results->success = true;
    //     } else {
    //         $results->success = false;
    //     }
    //     break;
    case 'modifMdpUser':
        $results->user = $user->modifMdpUser($data->codeRecovery, $data->mdp);
        if ($results->user) {
            $results->success = true;
        } else {
            $results->success = false;
        }
        break;
    case 'sendMailTest':
        $to = 'heliasvec@gmail.com';
        $subject = 'test';
        $bodyTxt = 'Test \n Test de PHPMailer';
        $bodyHtml = '<h1>Test</h1> <br> <p>Test de PHPMailer</p>';

        $results->resultMail = sendMail($to, $subject, $bodyTxt, $bodyHtml);
        break;
    // utilisateur
    case 'getUsers':
        $results->users = $user->getUsers();
        if ($results->users) {
            $results->success = true;
            $results->message = 'users récupérés';
        } else {
            $results->success = false;
            $results->message = 'users non récupérés';
        }
        break;
    case 'createUser':
        $result = $user->createUser($data->user);
        $results->success = $result->success;
        $results->message = $result->message;
        break;
    case 'validateInscription':
        $result = $user->validateInscription($data->code);
        $results->success = $result->success;
        $results->message = $result->message;
        break;
    case 'updateUser':
        $results->updatingUser = $user->updateUser($data->user);
        break;
    case 'modifierPrivilege':
        $result = $user->modifierPrivilege($data->idUser, $data->idPrivilege);
        $results->success = $result->success;
        $results->message = $result->message;
        break;
    case 'deleteUser':
        $results->deletingUser = $user->deleteUser($data->idUser);
        break;
    case 'deconnexion':
        $result = $user->deconnectUser($data->token);
        $results->success = $result->success;
        $results->message = $result->message;
        break;
    case 'nettoyerToken':
        $user->nettoyerToken();
        break;
    case 'checkTokenAccess':
        var_dump($data->token);
        $result = $user->checkTokenAccess($data->token);
        $results->success = $result->success;
        $results->message = $result->message;
        break;
    // vehicule
    case 'getVehicules':
        $vehicule = new Vehicule($db);
        $result = $vehicule->getVehicules();
        $results->vehicules = $result->vehicules;
        $results->success = $result->success;
        $results->message = $result->message;
        break;
    case 'createVehicule':
        $vehicule = new Vehicule($db);
        $results->creatingVehicule = $vehicule->createVehicule($data->idUser, $data->vehicule);
        break;
    case 'updateVehicule':
        $vehicule = new Vehicule($db);
        $results->updatingVehicule = $vehicule->updateVehicule($data->vehicule);
        break;
    case 'deleteVehicule':
        $vehicule = new Vehicule($db);
        $results->deletingVehicule = $vehicule->deleteVehicule($data->idVehicule);
        break;
    case 'loadImage':
        $vehicule = new Vehicule($db);
        $result = $vehicule->loadImage($data->idVehicule, $data->fileName, $data->fileContent);
        $results->success = $result->success;
        $results->message = $result->message;
        break;
    case 'getDistantImages':
        $vehicule = new Vehicule($db);
        $result = $vehicule->getDistantImages($data->idVehicule);
        $results->success = $result->success;
        $results->message = $result->message;
        $results->distantImages = $result->distantImages;
        break;
    case 'downloadImage':
        $vehicule = new Vehicule($db);
        $result = $vehicule->downloadImage($data->idVehicule, $data->fileName);
        $results->success = $result->success;
        $results->message = $result->message;
        $results->imageData = $result->imageData;
        break;
    case 'deleteImage':
        $vehicule = new Vehicule($db);
        $result = $vehicule->deleteImage($data->idVehicule, $data->fileName);
        $results->success = $result->success;
        $results->message = $result->message;
        break;
    // marque
    case 'getMarques':
        $marque = new Marque($db);
        $results->marques = $marque->getMarques();
        break;
    case 'createMarque':
        $marque = new Marque($db);
        $results->creatingMarque = $marque->createMarque($data->marque);
        break;
    case 'updateMarque':
        $marque = new Marque($db);
        $results->updatingMarque = $marque->updateMarque($data->marque);
        break;
    case 'deleteMarque':
        $marque = new Marque($db);
        $results->deletingMarque = $marque->deleteMarque($data->idMarque);
        break;
    // modele
    case 'getModeles':
        $modele = new Modele($db);
        $results->modeles = $modele->getModeles();
        break;
    case 'createModele':
        $modele = new Modele($db);
        $results->creatingModele = $modele->createModele($data->modele);
        break;
    case 'updateModele':
        $modele = new Modele($db);
        $results->updatingModele = $modele->updateModele($data->modele);
        break;
    case 'deleteModele':
        $modele = new Modele($db);
        $results->deletingModele = $modele->deleteModele($data->idModele);
        break;
    // privilegesRef
    case 'getPrivilegesRef':
        $privilegesRef = new PrivilegesRef($db);
        $results->privilegesRef = $privilegesRef->getPrivilegesRef();
        break;
    case 'createPrivilegesRef':
        $privilegesRef = new PrivilegesRef($db);
        $results->creatingPrivilegesRef = $privilegesRef->createPrivilegesRef($data->privilegesRef);
        break;
    case 'updatePrivilegesRef':
        $privilegesRef = new PrivilegesRef($db);
        $results->updatingPrivilegesRef = $privilegesRef->updatePrivilegesRef($data->privilegesRef);
        break;
    case 'deletePrivilegesRef':
        $privilegesRef = new PrivilegesRef($db);
        $results->deletingPrivilegesRef = $privilegesRef->deletePrivilegesRef($data->idPrivRef);
        break;
    case 'getPrivilegesFromUser':
        $privileges = new Privileges($db);
        $results->privileges = $privileges->getPrivilegesFromUser($data->idUser);
        break;
    // privileges
    case 'getPrivileges':
        $privileges = new Privileges($db);
        $results->privileges = $privileges->getPrivileges();
        break;
    case 'createPrivileges':
        $privileges = new Privileges($db);
        $results->creatingPrivileges = $privileges->createPrivileges($data->privilege->idUser, $data->privilege->idPrivRef);
        break;
    case 'deletePrivileges':
        $privileges = new Privileges($db);
        $results->deletingPrivileges = $privileges->deletePrivileges($data->idUser, $data->idPrivRef);
        break;
    default:
        http_response_code(404);
        echo json_encode(array('error' => 'Invalid request'));
        exit();
}

echo json_encode($results);
