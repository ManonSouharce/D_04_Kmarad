<?php

class SignalementDAO{

    private PDO $pdo;

    public function __construct(PDO $pdo){
        $this->pdo = $pdo;
    }

    public function setPDO(PDO $pdo): void{
        $this->pdo = $pdo;
    }

    public function getPDO(): PDO{
        return $this->pdo;
    }

    public function hydrate(array $data): Signalement{
        $signalement = new Signalement();
        $signalement->setId($data['id_signalement']);
        $signalement->setSignaleur($data['id_signaleur']);
        $signalement->setSignale($data['id_signale']);
        $signalement->setMessage($data['id_message']);
        $signalement->setContenuDuSignalement($data['contenu_du_signalement']);
        return $signalement;
    }

    public function hydrateAll(array $data): array{
        $signalements = [];
        foreach($data as $row){
            $signalements[] = $this->hydrate($row);
        }
        return $signalements;
    }

    public function find(int $id): ?Signalement{
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "SIGNALEMENT WHERE id_signalement = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->bindValue(':id', $id, PDO::PARAM_INT);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $data = $pdoStatement->fetch();
        if($data){
            return $this->hydrate($data);
        }
        return null;
    }

    public function findAll(): array{
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "SIGNALEMENT";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $data = $pdoStatement->fetchAll();
        return $this->hydrateAll($data);
    }
}