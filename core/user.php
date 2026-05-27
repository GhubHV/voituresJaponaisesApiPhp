<?php

class User
{
    private $connection;

    const TIMEOUT = 86400;

    public function __construct($db)
    {
        $this->connection = $db;
    }

    public function getUsers()
    {
        $query = "SELECT * FROM user";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getUserById($idUser)
    {
        $query = "SELECT * FROM user WHERE id = :id";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':id', $idUser);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function createUser($user)
    {
        // Vérifier si l'utilisateur existe deja dans la BDD et refuser l'inscription si c'est le cas
        $query = "SELECT * FROM user WHERE email = :email";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':email', $user->email);
        $stmt->execute();
        $existingUser = $stmt->fetch(PDO::FETCH_OBJ);
        if ($existingUser) {
            $result = new stdClass();
            $result->success = false;
            $result->message = "L'utilisateur existe deja";
            return $result;
        }

        // Vérifier si l'email est valide
        if (!filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            $result = new stdClass();
            $result->success = false;
            $result->message = "L'email n'est pas valide";
            return $result;
        }

        // Vérifier si le mot de passe est assez fort, avec des majuscules, des minuscules, des chiffres et des caractères spéciaux
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $user->mdp)) {
            $result = new stdClass();
            $result->success = false;
            $result->message = "Le mot de passe doit contenir au moins 8 caracteres, une majuscule, une minuscule, un chiffre et un caractere special";
            return $result;
        }

        // Générer un code de confirmation
        $codeUser = $this->generateCodeUser();
        $sel = $this->generateSel();
        $hashMdp = hash('sha512', $user->mdp . $sel);
        try {
            $query = "INSERT INTO user (nom, prenom, email, mdp, sel, codeUser) VALUES (:nom, :prenom, :email, :mdp, :sel, :codeUser)";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':nom', $user->nom, PDO::PARAM_STR);
            $stmt->bindParam(':prenom', $user->prenom, PDO::PARAM_STR);
            $stmt->bindParam(':email', $user->email, PDO::PARAM_STR);
            $stmt->bindParam(':mdp', $hashMdp, PDO::PARAM_STR);
            $stmt->bindParam(':sel', $sel, PDO::PARAM_STR);
            $stmt->bindParam(':codeUser', $codeUser, PDO::PARAM_STR);
            $stmt->execute();

            // // Envoi du mail
            // $to = $user->email;
            // $subject = 'Confirmation de la création de votre compte';
            // $bodyTxt = "Bonjour " . $user->prenom . ",\n\nVotre compte a été créé avec succès. Bienvenue !";
            // $bodyHtml = "<h1>Bonjour " . htmlspecialchars($user->prenom) . ",</h1><p>Votre compte a été créé avec succès. Bienvenue !</p>";
            // sendMail($to, $subject, $bodyTxt, $bodyHtml);

            // Envoi du mail
            $resultMail = $this->sendMailConfirm($user->email);

            if (!$resultMail->success) {
                $result = new stdClass();
                $result->success = false;
                $result->message = $resultMail->message;
                return $result;
            }

            $result = new stdClass();
            $result->success = true;
            $result->message = "Compte cree. Un email de validation vous a ete envoye.";
            return $result;
        } catch (PDOException $e) {
            $result = new stdClass();
            $result->success = false;
            $result->message = $e->getMessage();
            return $result;
        }
    }

    public function validateInscription($codeUser)
    {
        $user = $this->getUserFromCodeUser($codeUser);

        if (!$user) {
            $result = new stdClass();
            $result->success = false;
            $result->message = "L'utilisateur n'existe pas";
            return $result;
        }

        try {
            $query = "UPDATE user SET verif = 1 WHERE codeUser = :codeUser";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':codeUser', $codeUser);
            $stmt->execute();

            $result = new stdClass();
            $result->success = true;
            $result->message = "Compte valide. Vous pouvez maintenant vous connecter.";
            return $result;
        } catch (PDOException $e) {
            $result = new stdClass();
            $result->success = false;
            $result->message = $e->getMessage();
            return $result;
        }
    }

    public function generateSel()
    {
        return bin2hex(random_bytes(16));
    }

    public function generateCodeUser()
    {
        return bin2hex(random_bytes(16));
    }

    public function getUserFromCodeRecovery($codeRecovery)
    {
        // error_log("user.php : getUserFromCodeRecovery - codeRecovery: " . $codeRecovery);
        $query = "SELECT * FROM user WHERE codeRecovery = :codeRecovery";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':codeRecovery', $codeRecovery);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }
    public function getUserFromCodeUser($codeUser)
    {
        // error_log("user.php : getUserFromCodeRecovery - codeUser: " . $codeUser);
        $query = "SELECT * FROM user WHERE codeUser = :codeUser";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':codeUser', $codeUser);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function updateUser($user)
    {
        // modification de l'email necessite une procedure specifique

        $sel = $this->generateSel();
        $hashMdp = hash('sha512', $user->mdp . $sel);
        try {
            $query = "UPDATE user SET nom = :nom, prenom = :prenom, mdp = :mdp, sel = :sel WHERE idUser = :idUser";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idUser', $user->idUser, PDO::PARAM_INT);
            $stmt->bindParam(':nom', $user->nom, PDO::PARAM_STR);
            $stmt->bindParam(':prenom', $user->prenom, PDO::PARAM_STR);
            $stmt->bindParam(':mdp', $hashMdp, PDO::PARAM_STR);
            $stmt->bindParam(':sel', $sel, PDO::PARAM_STR);
            $stmt->execute();

            return "User updated successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }

    public function modifierPrivilege($idUser, $idPrivilege)
    {
        try {
            $query = "UPDATE user SET idPrivilege = :idPrivilege WHERE idUser = :idUser";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idUser', $idUser, PDO::PARAM_INT);
            $stmt->bindParam(':idPrivilege', $idPrivilege, PDO::PARAM_INT);
            $stmt->execute();

            $result = new stdClass();
            $result->success = false;
            $result->message = "IdPrivilege updated successfully";
            return $result;
        } catch (PDOException $e) {
            // Handle exception
            $result = new stdClass();
            $result->success = false;
            $result->message = $e->getMessage();
            return $result;
        }
    }

    public function deleteUser($idUser)
    {
        try {
            $query = "DELETE FROM user WHERE idUser = :idUser";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idUser', $idUser);
            $stmt->execute();
            return "User deleted successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }

    public function requestConnexion($email, $mdp)
    {
        // récupérer le sel de l'utilisateur, le concatener avec mdp et le hasher avec sha512, puis le comparer avec celui de la BDD
        // si ok, renvoyer l'utilisateur
        $query = "SELECT * FROM user WHERE email = :email";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_OBJ);
        $sel = $user->sel;
        $hashMdp = hash('sha512', $mdp . $sel);
        if ($hashMdp == $user->mdp) {
            return $user;
        }
        return null;
    }

    public function deconnectUser($token)
    {
        try {
            // 🧪 Debug
            // var_dump("Token nettoyé : [$token]");

            // 🔄 Suppression dans la BDD
            $query = "DELETE FROM access WHERE token = :token";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':token', $token);
            $stmt->execute();

            $deleted = $stmt->rowCount();

            $result = new stdClass();
            if ($deleted > 0) {
                $result->success = true;
                $result->message = "Déconnexion effectuée.";
            } else {
                $result->success = false;
                $result->message = "Aucun token correspondant trouvé.";
            }
            return $result;
        } catch (PDOException $e) {
            $result = new stdClass();
            $result->success = false;
            $result->message = $e->getMessage();
            return $result;
        }
    }

    // 🔧 Fonction utilitaire pour savoir si une chaîne est bien du JSON
    private function isJson($string)
    {
        json_decode($string);
        return (json_last_error() === JSON_ERROR_NONE);
    }

    // public function deconnectUser($token)
    // {
    //     try {
    //         $query = "DELETE FROM access WHERE token = :token";
    //         $stmt = $this->connection->prepare($query);
    //         $stmt->bindParam(':token', $token);
    //         $stmt->execute();

    //         $result = new stdClass();
    //         $result->success = true;
    //         $result->message = "Deconnexion effectuée.";
    //         return $result;
    //     } catch (PDOException $e) {
    //         $result = new stdClass();
    //         $result->success = false;
    //         $result->message = $e->getMessage();
    //         return $result;
    //     }
    // }

    public function nettoyerToken()
    {
        var_dump("nettoyerToken");
        var_dump(self::TIMEOUT);
        var_dump(time());
        try {
            $limitTime = time() - self::TIMEOUT;
            $query = "DELETE FROM access WHERE dateToken < FROM_UNIXTIME(:limitTime)";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':limitTime', $limitTime, PDO::PARAM_INT);
            $stmt->execute();

            var_dump($limitTime);

            $result = new stdClass();
            $result->success = true;
            $result->message = "Tokens nettoyés.";
            return $result;
        } catch (PDOException $e) {
            $result = new stdClass();
            $result->success = false;
            $result->message = $e->getMessage();
            return $result;
        }
    }

    public function generateTokenAccess($user)
    {
        $token = bin2hex(random_bytes(16));
        $query = "INSERT INTO access (token, idUser) VALUES (:token, :idUser)";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':idUser', $user->idUser, PDO::PARAM_INT);
        $stmt->execute();
        return $token;
    }

    public function checkTokenAccess($token)
    {
        try {
            date_default_timezone_set('Europe/Berlin');
            $limitTime = time() - self::TIMEOUT;
            var_dump(date("Y-m-d H:i:s", $limitTime));
            $query = "SELECT * FROM access WHERE token = :token AND dateToken > FROM_UNIXTIME(:limitTime)";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':limitTime', $limitTime, PDO::PARAM_INT);
            $stmt->bindParam(':token', $token);
            $stmt->execute();
            $access = $stmt->fetch(PDO::FETCH_OBJ);

            if ($access == null) {
                $result = new stdClass();
                $result->success = false;
                $result->message = "Token non valide.";
                return $result;
            }
            $result = new stdClass();
            $result->success = true;
            $result->message = "Token valide.";
            return $result;
        } catch (PDOException $e) {
            $result = new stdClass();
            $result->success = false;
            $result->message = $e->getMessage();
            return $result;
        }
    }

    // public function sendMailRecovery($email)
    // {
    //     $to = 'heliasvec@gmail.com';
    //     $subject = 'test';
    //     $bodyTxt = 'Test \n Test de PHPMailer';
    //     $bodyHtml = '<h1>Test</h1> <br> <p>Test de PHPMailer</p>';

    //     return sendMail($to, $subject, $bodyTxt, $bodyHtml);

    //     $query = "SELECT * FROM user WHERE email = :email";
    //     $stmt = $this->connection->prepare($query);
    //     $stmt->bindParam(':email', $email);
    //     $stmt->execute();
    //     $user = $stmt->fetch(PDO::FETCH_OBJ);
    //     if ($user) {
    //         $code = $this->generateCodeUser();
    //         $sel = $user->sel;
    //         $hashCode = hash('sha512', $code . $sel);
    //         $query = "UPDATE user SET codeRecovery = :codeRecovery WHERE email = :email";
    //         $stmt = $this->connection->prepare($query);
    //         $stmt->bindParam(':email', $email);
    //         $stmt->bindParam(':codeRecovery', $hashCode);
    //         $stmt->execute();
    //         // sendMailRecovery($email, $code);
    //         return true;
    //     }
    //     return false;
    // }

    // envoyer un mail de reinitialisation
    public function sendMailRecovery($email)
    {
        // Vérifier si l'utilisateur existe dans la base de données
        $query = "SELECT * FROM user WHERE email = :email";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_OBJ);

        if ($user) {
            // Générer un code de récupération
            $code = $this->generateCodeUser();
            // $sel = $user->sel;
            // $hashCode = hash('sha512', $code . $sel);

            // Mettre à jour le code de récupération dans la base de données
            $query = "UPDATE user SET codeRecovery = :codeRecovery WHERE email = :email";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':codeRecovery', $code);
            $stmt->execute();
            $lien = "https://devhlop.fr/apiVoituresJap/pages/modifMdpUser.php?codeRecovery=$code";

            // Préparer le contenu du mail
            $to = $email;
            $subject = 'Réinitialisation de votre mot de passe';
            $bodyTxt = "Bonjour,\n\nVous avez demandé à réinitialiser votre mot de passe. Cliquez ici : $lien\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet email.";
            $bodyHtml = "<h1>Réinitialisation de votre mot de passe</h1><p>Bonjour,</p><p>Vous avez demandé à réinitialiser votre mot de passe. <a href='$lien'>Cliquez ici</a></p><p>Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.</p>";

            // Envoyer l'email
            return sendMail($to, $subject, $bodyTxt, $bodyHtml);
        }

        $resultMail = new stdClass();
        $resultMail->success = false;
        $resultMail->message = "Mailer Error: cet email n'existe pas";
        return $resultMail;
    }

    // public function sendMailConfirm($email)
    // {
    //     // Vérifier si l'utilisateur existe
    //     $query = "SELECT * FROM user WHERE email = :email";
    //     $stmt = $this->connection->prepare($query);
    //     $stmt->bindParam(':email', $email);
    //     $stmt->execute();
    //     $user = $stmt->fetch(PDO::FETCH_OBJ);

    //     if ($user) {
    //         // Générer un token de validation
    //         $verif = bin2hex(random_bytes(32)); // 64 caractères sécurisés

    //         // Sauvegarder le token dans la base
    //         $update = $this->connection->prepare("UPDATE user SET verif = :verif WHERE email = :email");
    //         $update->bindParam(':verif', $verif);
    //         $update->bindParam(':email', $email);
    //         $update->execute();

    //         // Lien de validation
    //         // $validationLink = "https://devhlop.fr/apiVoituresJap/validate.php?verif=" . $verif;
    //         $validationLink = "https://devhlop.fr/apiVoituresJap/validate.php?code=" . urlencode($user->codeUser);

    //         // Préparer le contenu du mail
    //         $to = $email;
    //         $subject = 'Validez votre inscription';
    //         $bodyTxt = "Bonjour $user->prenom $user->nom,\n\nMerci pour votre inscription. Pour valider votre compte, cliquez sur ce lien : $validationLink";
    //         $bodyHtml = "<h1>Bienvenue $user->prenom $user->nom,</h1>
    //                  <p>Merci pour votre inscription !</p>
    //                  <p>Pour activer votre compte, veuillez cliquer sur le lien suivant :</p>
    //                  <p><a href='$validationLink'>Valider mon compte</a></p>
    //                  <p>Si vous n'avez pas demandé cette inscription, ignorez simplement cet e-mail.</p>";

    //         // Envoi du mail
    //         $success = sendMail($to, $subject, $bodyTxt, $bodyHtml);

    //         // Résultat
    //         $resultMail = new stdClass();
    //         $resultMail->success = $success;
    //         $resultMail->message = $success
    //             ? "Un e-mail de validation a été envoyé à $email"
    //             : "Erreur lors de l’envoi du mail";

    //         return $resultMail;
    //     }

    //     $resultMail = new stdClass();
    //     $resultMail->success = false;
    //     $resultMail->message = "Utilisateur introuvable avec cet email";
    //     return $resultMail;
    // }

    public function sendMailConfirm($email)
    {
        // Vérifier si l'utilisateur existe
        $query = "SELECT * FROM user WHERE email = :email";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_OBJ);

        if ($user) {
            // Lien de validation
            $validationLink = "https://devhlop.fr/apiVoituresJap/pages/validationInscription.php?code=" . urlencode($user->codeUser);

            // Préparer le contenu du mail
            $to = $email;
            $subject = 'Validez votre inscription';
            $bodyTxt = "Bonjour $user->prenom $user->nom,\n\nMerci pour votre inscription. Pour valider votre compte, cliquez sur ce lien : $validationLink";
            $bodyHtml = "<h1>Bienvenue $user->prenom $user->nom,</h1>
                 <p>Merci pour votre inscription !</p>
                 <p>Pour activer votre compte, veuillez cliquer sur le lien suivant :</p>
                 <p><a href='$validationLink'>Valider mon compte</a></p>
                 <p>Si vous n'avez pas demandé cette inscription, ignorez simplement cet e-mail.</p>";

            // Envoi du mail
            $success = sendMail($to, $subject, $bodyTxt, $bodyHtml);

            // Résultat
            $resultMail = new stdClass();
            $resultMail->success = $success;
            $resultMail->message = $success
                ? "Un e-mail de validation a été envoyé à $email"
                : "Erreur lors de l’envoi du mail";

            return $resultMail;
        }

        $resultMail = new stdClass();
        $resultMail->success = false;
        $resultMail->message = "Utilisateur introuvable avec cet email";
        return $resultMail;
    }

    // modifier le mot de passe de l'utilisateur
    // public function modifMdpUser($codeRecovery, $password) {
    //     // Récupérer l'utilisateur et son sel
    //     $query = "SELECT sel FROM user WHERE codeRecovery = :codeRecovery";
    //     $stmt = $this->connection->prepare($query);
    //     $stmt->bindParam(':codeRecovery', $codeRecovery);
    //     $stmt->execute();
    //     $user = $stmt->fetch(PDO::FETCH_OBJ);

    //     if ($user) {
    //         // Hash sécurisé
    //         $hashMdp = password_hash($password, PASSWORD_DEFAULT);

    //         // Mise à jour du mot de passe et invalidation du codeRecovery
    //         $query = "UPDATE user SET mdp = :mdp, codeRecovery = NULL WHERE codeRecovery = :codeRecovery";
    //         $stmt = $this->connection->prepare($query);
    //         $stmt->bindParam(':codeRecovery', $codeRecovery);
    //         $stmt->bindParam(':mdp', $hashMdp);
    //         return $stmt->execute();
    //     }
    //     return false;
    // }

    public function modifMdpUser($codeRecovery, $mdp)
    {
        try {
            $sel = $this->generateSel();
            $hashMdp = hash('sha512', $mdp . $sel);

            // Requête unique pour mettre à jour le mot de passe et invalider le codeRecovery
            $query = "UPDATE user SET mdp = :mdp, codeRecovery = NULL, sel = :sel WHERE codeRecovery = :codeRecovery";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':mdp', $hashMdp);
            $stmt->bindParam(':codeRecovery', $codeRecovery);
            $stmt->bindParam(':sel', $sel);
            $stmt->execute();

            error_log("user.php : modifMdpUser - stmt->rowCount(): " . $stmt->rowCount());

            // Vérifier si un utilisateur a été mis à jour
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Erreur SQL : " . $e->getMessage());
            return false;
        }
    }

    // public function formulaireInscription($username, $email, $mdp)
    // {
    //     try {
    //         $user = new User($this->connection);
    //         return $user->createUser($username, $email, $mdp);
    //     } catch (PDOException $e) {
    //         error_log("Erreur SQL : " . $e->getMessage());
    //         return false;
    //     }
    // }

    // Vérification périodique des comptes non confirmés 24h
    public function verifUsersNonConfirmes()
    {
        $query = "DELETE FROM user WHERE verif = 0 AND TIMESTAMPDIFF(SECOND, dateCreation, NOW()) > :timeout";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':timeout', self::TIMEOUT, PDO::PARAM_INT);

        try {
            $stmt->execute();
            $deletedCount = $stmt->rowCount();

            $result = new stdClass();
            $result->success = true;
            $result->message = "$deletedCount comptes non confirmés ont été supprimés.";
            return $result;
        } catch (PDOException $e) {
            $result = new stdClass();
            $result->success = false;
            $result->message = "Erreur lors de la suppression : " . $e->getMessage();
            return $result;
        }
    }
}
