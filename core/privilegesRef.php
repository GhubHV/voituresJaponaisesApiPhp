<?php

class PrivilegesRef
{
    private $connection;
    public function __construct($db)
    {
        $this->connection = $db;
    }

    public function getPrivilegesRef()
    {
        $query = "SELECT * FROM privilegesRef";
        $stmt = $this->connection->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getPrivilegesRefById($idPrivRef)
    {
        $query = "SELECT * FROM privilegesRef WHERE id = :id";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':id', $idPrivRef);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function createPrivilegesRef($privilegesRef)
    {
        try {
            $query = "INSERT INTO privilegesRef (idPrivRef, nom, description) VALUES (:idPrivRef, :nom, :description)";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idPrivRef', $privilegesRef->privilege, PDO::PARAM_INT);
            $stmt->bindParam(':nom', $privilegesRef->nom, PDO::PARAM_STR);
            $stmt->bindParam(':description', $privilegesRef->description, PDO::PARAM_STR);
            $stmt->execute();
            return "PrivilegesRef created successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }

    public function updatePrivilegesRef($privilegesRef)
    {
        try {
            $query = "UPDATE privilegesRef SET nom = :nom, description = :description WHERE idPrivRef = :idPrivRef";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idPrivRef', $privilegesRef->idPrivRef, PDO::PARAM_INT);
            $stmt->bindParam(':nom', $privilegesRef->nom, PDO::PARAM_STR);
            $stmt->bindParam(':description', $privilegesRef->description, PDO::PARAM_STR);
            $stmt->execute();
            return "PrivilegesRef updated successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }

    public function deletePrivilegesRef($idPrivRef)
    {
        try {
            $query = "DELETE FROM privilegesRef WHERE idPrivRef = :idPrivRef";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idPrivRef', $idPrivRef);
            $stmt->execute();
            return "PrivilegesRef deleted successfully";
        } catch (PDOException $e) {
            // Handle exception
            echo "Error: " . $e->getMessage();
        }
    }
    
}