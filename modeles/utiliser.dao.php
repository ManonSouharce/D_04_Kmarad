<?php

class utiliserDAO
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function setPDO(PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    public function getPDO(): PDO
    {
        return $this->pdo;
    }

    public function rejoindreSalon(int $idUtilisateur, int $idSalon): void
    {
        $sql = "SELECT 1 FROM UTILISER WHERE id_utilisateur = :user AND id_salon = :salon LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':user'  => $idUtilisateur,
            ':salon' => $idSalon
        ]);

        if (!$stmt->fetchColumn()) {
            $sqlInsert = "INSERT INTO UTILISER (id_utilisateur, id_salon) VALUES (:user, :salon)";
            $insert = $this->pdo->prepare($sqlInsert);
            $insert->execute([
                ':user'  => $idUtilisateur,
                ':salon' => $idSalon
            ]);
        }
    }
}