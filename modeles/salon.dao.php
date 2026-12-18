<?php
// =====================================================================
// SalonDAO : accès à la table SALON.
// Nouvelles méthodes : findByUtilisateur() et creerAvecCreateur() | recupererCreateurSalon()
// (avant : SQL écrit dans accueil.php et contrlCreerSalonRouge.php).
// =====================================================================

class SalonDAO
{
    // Connexion à la base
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

    // Transforme une ligne SQL (tableau) en objet Salon
    public function hydrate(array $data): Salon
    {
        $salon = new Salon();
        $salon->setId($data['id_salon']);
        $salon->setNom($data['nom_salon']);
        $salon->setCouleur($data['couleur_salon']);
        $salon->setIdEtablissement($data['id_etablissement']);
        $salon->setIdCreateur($data['id_utilisateur']);
        // id_utilisateur = id du créateur du salon
        return $salon;
    }

    // Transforme plusieurs lignes en tableau d'objets Salon
    public function hydrateAll(array $data): array
    {
        $salons = [];
        foreach ($data as $row) {
            $salons[] = $this->hydrate($row);
        }
        return $salons;
    }

    // Un salon par son id, ou null s'il n'existe pas
    public function find(int $id): ?Salon
    {
        $sql = "SELECT * FROM SALON WHERE id_salon = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id' => $id]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $data = $pdoStatement->fetch();
        // Pas de ligne -> null (sinon hydrate() planterait sur false)
        return $data ? $this->hydrate($data) : null;
    }

    // Tous les salons
    public function findAll(): array
    {
        $sql = "SELECT * FROM SALON";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $data = $pdoStatement->fetchAll();
        return $this->hydrateAll($data);
    }

    // NOUVEAU : les salons dont l'utilisateur est membre (table UTILISER) -> barre latérale
    public function findByUtilisateur(int $idUtilisateur): array
    {
        $sql = "SELECT S.*
                FROM SALON S
                INNER JOIN UTILISER U ON S.id_salon = U.id_salon
                WHERE U.id_utilisateur = :id_user
                ORDER BY S.id_salon";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id_user' => $idUtilisateur]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        return $this->hydrateAll($pdoStatement->fetchAll());
    }

    // NOUVEAU (maquette M7) : salons rouges/jaunes de l'établissement que l'utilisateur n'a PAS encore rejoints
    public function findRejoignables(int $idUtilisateur, int $idEtablissement): array
    {
        $sql = "SELECT S.*
                FROM SALON S
                WHERE S.id_etablissement = :etab
                  AND S.couleur_salon IN ('rouge', 'jaune')
                  AND S.id_salon NOT IN (SELECT U.id_salon FROM UTILISER U WHERE U.id_utilisateur = :id_user)
                ORDER BY S.id_salon DESC";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':etab' => $idEtablissement, ':id_user' => $idUtilisateur]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        return $this->hydrateAll($pdoStatement->fetchAll());
    }

    // Le salon vert (salon général) d'un établissement ; son id ou null
    public function trouverSalonVertParEtablissement(int $idEtablissement): ?int
    {
        $sql = "SELECT id_salon FROM SALON WHERE id_etablissement = :etab AND couleur_salon = 'vert' LIMIT 1";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':etab' => $idEtablissement]);
        $idSalon = $pdoStatement->fetchColumn();
        return $idSalon ? (int) $idSalon : null;
    }

    /**
     * NOUVEAU : crée un salon (rouge ou jaune) ET y inscrit son créateur.
     * Les 2 INSERT sont dans une transaction : soit les deux passent, soit aucun.
     * Renvoie l'id du nouveau salon.
     */
    public function creerAvecCreateur(string $nom, string $couleur, int $idEtablissement, int $idCreateur): int
    {
        // Début de la transaction
        $this->pdo->beginTransaction();
        try {
            // 1. Insertion du salon
            $stmt = $this->pdo->prepare(
                "INSERT INTO SALON (nom_salon, couleur_salon, id_etablissement, id_utilisateur) VALUES (:nom, :couleur, :etab, :createur)"
            );
            $stmt->execute([':nom' => $nom, ':couleur' => $couleur, ':etab' => $idEtablissement, ':createur' => $idCreateur]);

            // Id auto-incrémenté du salon qu'on vient de créer
            $idSalon = (int) $this->pdo->lastInsertId();

            // 2. Le créateur devient membre du salon
            $stmt = $this->pdo->prepare("INSERT INTO UTILISER (id_utilisateur, id_salon) VALUES (:user, :salon)");
            $stmt->execute([':user' => $idCreateur, ':salon' => $idSalon,]);

            // Tout s'est bien passé : on valide
            $this->pdo->commit();
            return $idSalon;
        } catch (Exception $e) {
            // Une erreur : on annule les deux insertions
            $this->pdo->rollBack();
            // On relance l'erreur pour que index.php l'affiche
            throw $e;
        }
    }

    /*======================================================================================================
    Nouveau : récupérer le créateur d'un salon rouge ou jaune : 
    =================================================================================================*/
    public function recupererCreateurSalon(int $idSalon): ?int
    {
        // requête sql pour récupérer l'id du créateur dans le salon concerné
        $sql = "SELECT id_utilisateur FROM SALON WHERE id_salon = :idSalon";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':idSalon' => $idSalon]);

        // récupération du résultat dans la variable idCréateur
        $idCreateur = $pdoStatement->fetchColumn();

        // renvoie juste le résultat pour être exploitable.
        return $idCreateur ? (int) $idCreateur : null;
    }

    /*===========================================================================================
    Nouveau : fontion qui vérifie si l'utilisteur est inscrit dans le salon : 
    =============================================================================================*/
    public function estInscritDansSalon(int $idUtilisateur, int $idSalon): bool
    {
        $sql = "SELECT COUNT(*) FROM UTILISER
            WHERE id_utilisateur = :user AND id_salon = :salon";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':user' => $idUtilisateur, ':salon' => $idSalon]);
        return $pdoStatement->fetchColumn() > 0;
    }
}
