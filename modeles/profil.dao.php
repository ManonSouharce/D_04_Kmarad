<?php

class ProfilDAO{
    private ?PDO $pdo;    

    public function __construct(?PDO $pdo=null){
        $this->pdo = $pdo;
    }

    private function getPdo(): PDO{

        return $this->pdo;

    }

    private function setPdo(PDO $pdo): void{

        $this->pdo = $pdo;

    }

    private function hydrate(array $tableau): Profil{
        $profil = new Profil();
        $profil->setId($tableau['id_utilisateur']);
        $profil->setPseudo($tableau['pseudo']);
        $profil->setNom($tableau['nom']);
        $profil->setPrenom($tableau['prenom']);
        $profil->setEmail($tableau['mail']);
        $profil->setSolde($tableau['solde_pieces']);
        $profil->setEtablissement($tableau['etablissement']);
        $profil->setRole($tableau['role']);
        $profil->setMdp($tableau['mdp']);
        $profil->setAvatar($tableau['avatar']);
        return $profil;
    }

    private function hydrateAll(array $tableau): array{
        $profils = [];
        foreach($tableau as $ligne){
            $profil = $this->hydrate($ligne);
            $profils[] = $profil;
        }
        return $profils;
    }

    public function findAll(): array{
        //requete
        $sql = "SELECT * FROM " . PREFIXE_TABLE ."UTILISATEUR";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetchAll();
        $profils = $this->hydrateAll($tableau);
        return $profils;
    }

    public function find(int $id): ?Profil{
        //requete
        $sql = "SELECT * FROM " . PREFIXE_TABLE ."UTILISATEUR WHERE id_utilisateur = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->bindValue(':id', $id, PDO::PARAM_INT);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetch();
        if($tableau){
            return $this->hydrate($tableau);
        }else{
            return null;
        }
    }

}