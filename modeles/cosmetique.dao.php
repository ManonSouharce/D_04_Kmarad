<?php

class CosmetiqueDAO{
    private ?PDO $pdo;

    public function __construct(?PDO $pdo=null){
        $this->pdo = $pdo;
    }

    /**
     * Get the value of pdo
     */ 
    public function getPdo(): ?PDO
    {
        return $this->pdo;
    }

    /**
     * Set the value of pdo
     *
     */ 
    public function setPdo(PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    public function find(?int $id): ?Cosmetique
    {
        $sql="SELECT * FROM ".PREFIXE_TABLE."cosmetique WHERE id= :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute(array("id"=>$id));
        $pdoStatement->setFetchMode(PDO::FETCH_CLASS | PDO::FETCH_PROPS_LATE, 'Cosmetique');
        $cosmetique = $pdoStatement->fetch();
        return $cosmetique;
    }

    public function findAll(){
        $sql="SELECT * FROM ".PREFIXE_TABLE."cosmetique";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetchAll();
        $cosmetiques = $this->hydrateAll($tableau);
        return $cosmetiques;
    }

        public function hydrate($tableauAssoc): ?Categorie
    {
        $categorie = new Categorie();
        $categorie->setId($tableauAssoc['id']);
        $categorie->setLibelle($tableauAssoc['libelle']);
        return $categorie;
    }

    public function hydrateAll($tableau): ?array
    {
        $cosmetiques = [];
        foreach($tableau as $tableauAssoc){
            $cosmetique = $this->hydrate($tableauAssoc);
            $cosmetiques[] = $cosmetique;
            }
        return $cosmetiques;
    }
}