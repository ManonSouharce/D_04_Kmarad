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
        $sql="SELECT * FROM ".PREFIXE_TABLE."COSMETIQUE WHERE id_cosmetique= :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute(array(':id' => $id));
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetch();
        $cosmetique = $this->hydrate($tableau);
        return $cosmetique;
    }

    public function findAll(){
        $sql="SELECT * FROM ".PREFIXE_TABLE."COSMETIQUE";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetchAll();
        $cosmetiques = $this->hydrateAll($tableau);
        return $cosmetiques;
    }

        public function hydrate($tableauAssoc): ?Cosmetique
    {
        $cosmetique = new Cosmetique();
        $cosmetique->setId($tableauAssoc['id_cosmetique']);
        $cosmetique->setNom($tableauAssoc['nom_cosmetique']);
        $cosmetique->setPrix($tableauAssoc['prix_cosmetique']);
        $cosmetique->setCategorie($tableauAssoc['categorie']);
        return $cosmetique;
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