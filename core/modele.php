<?php

class Modele
{
    private $connection;
    public function __construct($db)
    {
        $this->connection = $db;
    }

    public function getModeles()
    {
        $query = "SELECT * FROM modele";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getModeleById($idModele)
    {
        $query = "SELECT * FROM modele WHERE id = :id";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':id', $idModele);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function createModele($modele)
    {
        try {
            $query = "INSERT INTO modele (idMarque, nom, annee) VALUES (:idMarque, :nom, :annee)";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idMarque', $modele->idMarque, PDO::PARAM_INT);
            $stmt->bindParam(':nom', $modele->nom, PDO::PARAM_STR);
            $stmt->bindParam(':annee', $modele->annee, PDO::PARAM_INT);
            $stmt->execute();
            return "Modele created successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }

    public function updateModele($modele)
    {
        try {
            $query = "UPDATE modele SET idMarque = :idMarque, nom = :nom, annee = :annee WHERE id = :id";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':id', $modele->id, PDO::PARAM_INT);
            $stmt->bindParam(':idMarque', $modele->idMarque, PDO::PARAM_INT);
            $stmt->bindParam(':nom', $modele->nom, PDO::PARAM_STR);
            $stmt->bindParam(':annee', $modele->annee, PDO::PARAM_INT);
            $stmt->execute();
            return "Modele updated successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }

    public function deleteModele($idModele)
    {
        try {
            $query = "DELETE FROM modele WHERE idModele = :idModele";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idModele', $idModele);
            $stmt->execute();
            return "Modele deleted successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }
}