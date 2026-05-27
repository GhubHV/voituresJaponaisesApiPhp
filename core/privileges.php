<?php

class Privileges
{
    private $connection;
    public function __construct($db)
    {
        $this->connection = $db;
    }

    public function getPrivilegesFromUser($idUser)
    {
        // $query = "SELECT * FROM privileges  WHERE idUser = :idUser";
        $query = "SELECT P.*, PR.* FROM privileges AS P JOIN privilegesRef AS PR ON P.idPrivRef = PR.idPrivRef WHERE P.idUser = :idUser";
        $stmt = $this->connection->prepare($query);
        $stmt->bindParam(':idUser', $idUser, PDO::PARAM_INT);
        // echo "getPrivileges 5\n";
        if ($stmt->execute()) {
            return $stmt->fetchAll(PDO::FETCH_OBJ);
        } else {
            echo "Error: " . $stmt->errorInfo()[2];
            return null;
        }
    }
    
    public function getPrivileges()
    {
        $query = "SELECT P.*, PR.* FROM privileges AS P JOIN privilegesRef AS PR ON P.idPrivRef = PR.idPrivRef";
        $stmt = $this->connection->prepare($query);
        // echo "getPrivileges 5\n";
        if ($stmt->execute()) {
            return $stmt->fetchAll(PDO::FETCH_OBJ);
        } else {
            echo "Error: " . $stmt->errorInfo()[2];
            return null;
        }
    }

    public function createPrivileges($idUser, $idPrivRef)
    {
        try {
            $query = "INSERT INTO privileges (idUser, idPrivRef) VALUES (:idUser, :idPrivRef)";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idUser', $idUser, PDO::PARAM_INT);
            $stmt->bindParam(':idPrivRef', $idPrivRef, PDO::PARAM_INT);
            $stmt->execute();
            return "Privileges created successfully";
        } catch (PDOException $e) {
            echo "Error: " . $e->getMessage();
        }
    }

    public function deletePrivileges($idUser, $idPrivRef)
    {
        try {
            $query = "DELETE FROM privileges WHERE idUser = :idUser AND idPrivRef = :idPrivRef";
            $stmt = $this->connection->prepare($query);
            $stmt->bindParam(':idUser', $idUser, PDO::PARAM_INT);
            $stmt->bindParam(':idPrivRef', $idPrivRef, PDO::PARAM_INT);
            $stmt->execute();
            return "Privileges deleted successfully";
        } catch (PDOException $e) {
            echo "Error: " . $e->getMessage();
        }
    }
}
