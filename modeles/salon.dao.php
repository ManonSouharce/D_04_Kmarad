<?php

class salonDAO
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

    public function hydrate(array $data): Salon
    {
        $salon = new Salon();
        $salon->setId($data['id_salon']);
        $salon->setNom($data['nom_salon']);
        $salon->setCouleur($data['couleur_salon']);
        $salon->setIdEtablissement($data['id_etablissement']);
        return $salon;
    }

    public function hydrateAll(array $data): array
    {
        $salons = [];
        foreach ($data as $row) {
            $salons[] = $this->hydrate($row);
        }
        return $salons;
    }

    public function find(int $id): ?Salon
    {
        $sql = "SELECT * FROM SALON WHERE id_salon = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id' => $id]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $data = $pdoStatement->fetch();
        return $data ? $this->hydrate($data) : null;
    }

    public function findAll(): array
    {
        $sql = "SELECT * FROM SALON";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $data = $pdoStatement->fetchAll();
        return $this->hydrateAll($data);
    }

    public function trouverSalonVertParEtablissement(int $idEtablissement): ?int
    {
        $sql = "SELECT id_salon FROM SALON WHERE id_etablissement = :etab AND couleur_salon = 'vert' LIMIT 1";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':etab' => $idEtablissement]);
        $idSalon = $pdoStatement->fetchColumn();
        return $idSalon ? (int) $idSalon : null;
    }
}