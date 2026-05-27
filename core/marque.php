<?php

class Marque
{
    private $connection;
    public function __construct($db)
    {
        $this->connection = $db;
    }

    public function getMarques()
    {
        $query = "SELECT * FROM marque";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getMarqueById($idMarque)
    {
        $query = "SELECT * FROM marque WHERE id = :id";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':id', $idMarque);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function createMarque($marque)
    {
        try {
            $query = "INSERT INTO marque (nom) VALUES (:nom)";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':nom', $marque->nom, PDO::PARAM_STR);
            $stmt->execute();
            return "Marque created successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }

    public function updateMarque($marque)
    {
        try {
            $query = "UPDATE marque SET nom = :nom WHERE idMarque = :idMarque";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':nom', $marque->nom, PDO::PARAM_STR);
            $stmt->bindParam(':idMarque', $marque->idMarque, PDO::PARAM_INT);
            $stmt->execute();
            return "Marque updated successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }

    public function deleteMarque($idMarque)
    {
        try {
            $query = "DELETE FROM marque WHERE idMarque = :idMarque";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idMarque', $idMarque);
            $stmt->execute();
            return "Marque deleted successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }
}