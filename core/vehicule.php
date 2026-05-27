<?php

class Vehicule
{
    private $connection;

    public function __construct($db)
    {
        $this->connection = $db;
    }

    public function getVehicules()
    {

        try {
            $query = "SELECT * FROM vehicule";
            $stmt = $this->connection->prepare($query);
            $stmt->execute();
            $vehicules = $stmt->fetchAll(PDO::FETCH_OBJ);
            if ($vehicules == null) {
                $result = new stdClass();
                $result->success = false;
                $result->message = "Aucun vehicule trouvé.";
                return $result;
            }
            $result = new stdClass();
            $result->vehicules = $vehicules;
            $result->success = true;
            $result->message = "Vehicules trouvés.";
            return $result;
        } catch (PDOException $e) {
            $result = new stdClass();
            $result->success = false;
            $result->message = $e->getMessage();
            return $result;
        }
    }

    public function getVehiculeById($idVehicule)
    {
        $query = "SELECT * FROM vehicule WHERE id = :id";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':id', $idVehicule);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function createVehicule($idUser, $vehicule)
    {
        try {
            $imageData = $vehicule->imageBytesToString ?? null;

            if ($imageData && $vehicule->urlPhoto) {
                $decodedImage = base64_decode($imageData);
                // Enregistrer la nouvelle image
                file_put_contents("images/{$vehicule->urlPhoto}", $decodedImage);
            }

            $query = "INSERT INTO vehicule (idUser, idModele, descVehicule, couleur, annee, immatriculation, urlPhoto) VALUES (:idUser, :idModele, :descVehicule, :couleur, :annee, :immatriculation, :urlPhoto)";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idUser', $idUser, PDO::PARAM_INT);
            $stmt->bindParam(':idModele', $vehicule->idModele, PDO::PARAM_INT);
            $stmt->bindParam(':descVehicule', $vehicule->descVehicule, PDO::PARAM_STR);
            $stmt->bindParam(':couleur', $vehicule->couleur, PDO::PARAM_STR);
            $stmt->bindParam(':annee', $vehicule->annee, PDO::PARAM_INT);
            $stmt->bindParam(':immatriculation', $vehicule->immatriculation, PDO::PARAM_STR);
            $stmt->bindParam(':urlPhoto', $vehicule->urlPhoto, PDO::PARAM_STR);

            $stmt->execute();

            $this->cleanOrphanImages();

            return "Vehicule created successfully";
        } catch (PDOException $e) {
            // echo "a7";
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }

    // fonction de suppression des anciennes images
    public function cleanOrphanImages()
    {
        // récuperation des affiches des vehicules dans la db
        $query = "SELECT idVehicule, urlPhoto FROM vehicule";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        $vehicules = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // suppression des affiches orphelines
        $usedPhotos = [];
        foreach ($vehicules as $v) {
            $usedPhotos[] = "images/{$v['urlPhoto']}";
        }
        $dir = "images";
        $files = glob("$dir/*");
        echo var_dump($files);
        foreach ($files as $file) {
            if (!in_array($file, $usedPhotos)) {
                unlink($file);
            }
        }

        // récupération des vehicules dans la db
        $query = "SELECT idVehicule FROM vehicule";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        $vehicules = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // suppression des dossiers orphelins
        $usedPhotos = [];
        foreach ($vehicules as $v) {
            $usedPhotos[] = "images/{$v['idVehicule']}";
        }
        $dir = "images";
        $files = glob("$dir/*");
        foreach ($files as $file) {
            if (!in_array($file, $usedPhotos)) {
                rmdir($file);
            }
        }

        foreach ($vehicules as $v) {
            // récuperation des autres images du vehicule dans la db
            $query = "SELECT urlString FROM photos WHERE idVehicule = :idVehicule";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idVehicule', $v['idVehicule']);
            $stmt->execute();
            $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // suppression des images orphelines de ce vehicule
            $usedPhotos = [];
            foreach ($photos as $p) {
                $usedPhotos[] = "images/{$v['idVehicule']}/{$p['urlString']}";
            }
            $dir = "images/{$v['idVehicule']}";
            $files = glob("$dir/*");
            foreach ($files as $file) {
                if (!in_array($file, $usedPhotos)) {
                    unlink($file);
                }
            }
        }

        return "Nettoyage terminé";
    }

    public function updateVehicule($vehicule)
    {
        try {
            $imageData = $vehicule->imageBytesToString ?? null;

            if ($imageData && $vehicule->urlPhoto) {
                $decodedImage = base64_decode($imageData);
                // Enregistrer la nouvelle image
                file_put_contents("images/{$vehicule->urlPhoto}", $decodedImage);
            }

            // Mise à jour BDD
            $query = "UPDATE vehicule SET idUser = :idUser, idModele = :idModele, descVehicule = :descVehicule, couleur = :couleur, annee = :annee, immatriculation = :immatriculation, urlPhoto = :urlPhoto WHERE idVehicule = :idVehicule";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idVehicule', $vehicule->idVehicule, PDO::PARAM_INT);
            $stmt->bindParam(':idUser', $vehicule->idUser, PDO::PARAM_INT);
            $stmt->bindParam(':idModele', $vehicule->idModele, PDO::PARAM_INT);
            $stmt->bindParam(':descVehicule', $vehicule->descVehicule, PDO::PARAM_STR);
            $stmt->bindParam(':couleur', $vehicule->couleur, PDO::PARAM_STR);
            $stmt->bindParam(':annee', $vehicule->annee, PDO::PARAM_INT);
            $stmt->bindParam(':immatriculation', $vehicule->immatriculation, PDO::PARAM_STR);
            $stmt->bindParam(':urlPhoto', $vehicule->urlPhoto, PDO::PARAM_STR);

            $stmt->execute();

            $this->cleanOrphanImages();
            return "Vehicule updated successfully";
        } catch (PDOException $e) {
            echo "Error: " . $e->getMessage();
        }
    }

    public function loadImage($idVehicule, $fileName, $fileContent)
    {
        // Insérer l'image dans la base de données et l'enregistrer sur le serveur local
        try {
            $query = "INSERT INTO photos (idVehicule, urlString) VALUES (:idVehicule, :urlString)";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idVehicule', $idVehicule, PDO::PARAM_INT);
            $stmt->bindParam(':urlString', $fileName, PDO::PARAM_STR);
            $stmt->execute();

            $decodedImage = base64_decode($fileContent);
            // création du dossier si il n'existe pas
            if (!file_exists("images/{$idVehicule}")) {
                mkdir("images/{$idVehicule}", 0777, true);
            }
            // Enregistrer la nouvelle image
            file_put_contents("images/{$idVehicule}/{$fileName}", $decodedImage);

            $result = new stdClass();
            $result->success = true;
            $result->message = "Image uploaded successfully";
            return $result;
        } catch (PDOException $e) {
            $result = new stdClass();
            $result->success = false;
            $result->message = "Error: " . $e->getMessage();
            return $result;
        }
    }

    // Fonction pour obtenir la liste des images distantes
    public function getDistantImages($idVehicule)
    {
        //récupération des images du dossier "images/{$idVehicule}/" (seulement le nom du fichier sans le chemin)
        $distantImages = array_map('basename', glob("images/{$idVehicule}/*"));

        // Retourner la liste des images distantes
        $result = new stdClass();
        $result->distantImages = $distantImages;
        $result->success = true;
        $result->message = "Distant images retrieved successfully";
        return $result;
    }

    public function downloadImage($idVehicule, $fileName)
    {
        $filePath = "images/{$idVehicule}/" . basename($fileName);

        if (file_exists($filePath)) {
            $imageData = file_get_contents($filePath);
            $result = new stdClass();
            $result->imageData = base64_encode($imageData);
            $result->success = true;
            $result->message = "Image downloaded successfully";
            return $result;
            return base64_encode($imageData); // Retour en Base64
        } else {
            return null;
        }
    }


    public function deleteImage($idVehicule, $fileName)
    {
        try {
            $query = "DELETE FROM photos WHERE idVehicule = :idVehicule AND urlString = :urlString";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idVehicule', $idVehicule, PDO::PARAM_INT);
            $stmt->bindParam(':urlString', $fileName, PDO::PARAM_STR);
            $stmt->execute();

            $this->cleanOrphanImages();
            $result = new stdClass();
            $result->success = true;
            $result->message = "Image deleted successfully";
            return $result;
        } catch (PDOException $e) {
            $result = new stdClass();
            $result->success = false;
            $result->message = "Error: " . $e->getMessage();
            return $result;
        }
    }


    // ancienne version
    // public function deleteVehicule($idVehicule)
    // {
    //     try {
    //         $query = "DELETE FROM vehicule WHERE idVehicule = :idVehicule";
    //         $stmt = $this->connection->prepare($query);
    //         $stmt->bindParam(':idVehicule', $idVehicule);
    //         $stmt->execute();

    //         $this->cleanOrphanImages();
    //         return "Vehicule deleted successfully";
    //     } catch (PDOException $e) {
    //         // echo "a7";
    //         // Handle exception
    //         echo "Error: " . $e->getMessage();
    //     }
    // }

    public function deleteVehicule($idVehicule)
    {
        try {
            // 1. Récupérer les chemins des images associées
            $queryPhotos = "SELECT urlString FROM photos WHERE idVehicule = :idVehicule";
            $stmtPhotos = $this->connection->prepare($queryPhotos);
            $stmtPhotos->bindParam(':idVehicule', $idVehicule);
            $stmtPhotos->execute();
            $photos = $stmtPhotos->fetchAll(PDO::FETCH_COLUMN);

            // 2. Récupérer l'affiche (urlPhoto)
            $queryAffiche = "SELECT urlPhoto FROM vehicule WHERE idVehicule = :idVehicule";
            $stmtAffiche = $this->connection->prepare($queryAffiche);
            $stmtAffiche->bindParam(':idVehicule', $idVehicule);
            $stmtAffiche->execute();
            $urlAffiche = $stmtAffiche->fetchColumn();

            // 3. Supprimer les fichiers du disque
            foreach ($photos as $photo) {
                $filePath = "images/{$idVehicule}/{$photo}";
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }

            if ($urlAffiche) {
                $filePath = "images/" . $urlAffiche;
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }

            // 4. Supprimer les lignes de la table "photo"
            $deletePhotosQuery = "DELETE FROM photos WHERE idVehicule = :idVehicule";
            $stmtDeletePhotos = $this->connection->prepare($deletePhotosQuery);
            $stmtDeletePhotos->bindParam(':idVehicule', $idVehicule);
            $stmtDeletePhotos->execute();

            // 5. Supprimer la ligne de la table "vehicule"
            $queryVehicule = "DELETE FROM vehicule WHERE idVehicule = :idVehicule";
            $stmtVehicule = $this->connection->prepare($queryVehicule);
            $stmtVehicule->bindParam(':idVehicule', $idVehicule);
            $stmtVehicule->execute();

            return "Véhicule et images supprimés avec succès";
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }
}
