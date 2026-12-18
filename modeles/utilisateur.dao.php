<?php
/**
 * DAO de la table UTILISATEUR (fusion de l'ancien ProfilDAO et de l'ancien UtilisateurDao).
 * Tout le SQL qui lit ou modifie la table UTILISATEUR est ici.
 *
 * - find() / findAll() renvoient des objets Utilisateur (patron DAO : hydrate / hydrateAll).
 * - Les méthodes trouverPar...() renvoient toujours un tableau associatif (ou null),
 *   comme avant, pour ne pas casser le code qui les utilise déjà.
 */
class UtilisateurDAO
{
    private ?PDO $pdo;

    // Le contrôleur fournit la connexion : new UtilisateurDAO($this->getPdo())
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo;
    }

    public function getPdo(): ?PDO
    {
        return $this->pdo;
    }

    public function setPdo(?PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    // ------------------------------------------------------------------
    // Hydratation : tableau associatif (ligne de la BDD) -> objet Utilisateur
    // ------------------------------------------------------------------

    private function hydrate(array $tableau): Utilisateur
    {
        $utilisateur = new Utilisateur();
        $utilisateur->setId((int) $tableau['id_utilisateur']);
        $utilisateur->setPseudo($tableau['pseudo']);
        $utilisateur->setNom($tableau['nom']);
        $utilisateur->setPrenom($tableau['prenom']);
        $utilisateur->setEmail($tableau['mail']);
        // solde_pieces et etablissement peuvent être NULL en base
        $utilisateur->setSolde($tableau['solde_pieces'] !== null ? (int) $tableau['solde_pieces'] : null);
        $utilisateur->setEtablissement($tableau['etablissement'] !== null ? (int) $tableau['etablissement'] : null);
        $utilisateur->setRole($tableau['role']);
        $utilisateur->setMdp($tableau['mdp']);
        $utilisateur->setAvatar($tableau['avatar']);
        $utilisateur->setNewsletter(!empty($tableau['newsletter']));
        $utilisateur->setDateNewsletter($tableau['date_newsletter'] ?? null);
        return $utilisateur;
    }

    private function hydrateAll(array $tableau): array
    {
        $utilisateurs = [];
        foreach ($tableau as $ligne) {
            $utilisateurs[] = $this->hydrate($ligne);
        }
        return $utilisateurs;
    }

    // ------------------------------------------------------------------
    // Lecture : objets Utilisateur
    // ------------------------------------------------------------------

    // Tous les utilisateurs (tableau d'objets Utilisateur)
    public function findAll(): array
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "UTILISATEUR";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetchAll();
        return $this->hydrateAll($tableau);
    }

    // Un utilisateur par son id (objet Utilisateur), ou null s'il n'existe pas
    public function find(int $id): ?Utilisateur
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "UTILISATEUR WHERE id_utilisateur = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id' => $id]);
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetch();
        // fetch() renvoie false si rien trouvé -> on renvoie null au lieu de planter dans hydrate()
        if ($tableau === false) {
            return null;
        }
        return $this->hydrate($tableau);
    }

    // ------------------------------------------------------------------
    // Lecture : tableaux associatifs (utilisés par la connexion / l'inscription)
    // ------------------------------------------------------------------

    // Cherche un utilisateur par pseudo ; tableau associatif ou null
    public function trouverParPseudo(string $pseudo): ?array
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "UTILISATEUR WHERE pseudo = :pseudo LIMIT 1";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':pseudo' => $pseudo]);
        $user = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    // Cherche un utilisateur par e-mail (mis en minuscules)
    public function trouverParEmail(string $mail): ?array
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "UTILISATEUR WHERE mail = :mail LIMIT 1";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':mail' => strtolower(trim($mail))]);
        $user = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    // Cherche un utilisateur par identifiant (tableau). Pour un objet, utiliser find().
    public function trouverParId(int $id): ?array
    {
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "UTILISATEUR WHERE id_utilisateur = :id LIMIT 1";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id' => $id]);
        $user = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    // Vrai si le pseudo est déjà pris
    public function pseudoExiste(string $pseudo): bool
    {
        return $this->trouverParPseudo($pseudo) !== null;
    }

    // Vrai si l'e-mail est déjà utilisé
    public function mailExiste(string $mail): bool
    {
        return $this->trouverParEmail($mail) !== null;
    }

    // Id de l'établissement de l'utilisateur, ou null (utilisé par ControllerSalon)
    public function findIdEtablissement(int $idUtilisateur): ?int
    {
        $sql = "SELECT etablissement FROM " . PREFIXE_TABLE . "UTILISATEUR WHERE id_utilisateur = :id_user";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id_user' => $idUtilisateur]);
        $idEtab = $pdoStatement->fetchColumn();
        return $idEtab ? (int) $idEtab : null;
    }

    // Lit le solde actuel de pièces
    public function getSolde(int $idUtilisateur): int
    {
        $sql = "SELECT solde_pieces FROM " . PREFIXE_TABLE . "UTILISATEUR WHERE id_utilisateur = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id' => $idUtilisateur]);
        return (int) $pdoStatement->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Établissements (lecture de la table ETABLISSEMENT à partir d'un utilisateur)
    // ------------------------------------------------------------------

    // Retrouve l'établissement à partir du domaine de l'e-mail
    public function trouverEtablissementParMail(string $mail): ?array
    {
        // "x@iutbayonne.univ-pau.fr" -> "iutbayonne.univ-pau.fr"
        $domaine = strtolower(substr(strrchr($mail, '@'), 1));

        $pdoStatement = $this->pdo->query("SELECT * FROM " . PREFIXE_TABLE . "ETABLISSEMENT");
        $etablissements = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($etablissements as $e) {
            if (isset($e['domaine_mail'])) {
                $d = strtolower($e['domaine_mail']);
                // Domaine identique OU sous-domaine (ex : etud.univ-pau.fr pour univ-pau.fr)
                if ($domaine === $d || str_ends_with($domaine, '.' . $d)) {
                    return $e;
                }
            }
        }

        // Tout ce qui finit par univ-pau.fr est rattaché à l'UPPA (id 1)
        if ($domaine === 'univ-pau.fr' || str_ends_with($domaine, '.univ-pau.fr')) {
            return ['id_etablissement' => 1, 'nom' => 'UPPA'];
        }

        return null;
    }

    // Nom de l'établissement
    public function trouverNomEtablissement(int $idEtablissement): ?string
    {
        $sql = "SELECT nom_etablissement FROM " . PREFIXE_TABLE . "ETABLISSEMENT WHERE id_etablissement = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute([':id' => $idEtablissement]);
        $nom = $pdoStatement->fetchColumn();
        return $nom !== false ? (string) $nom : null;
    }

    // ------------------------------------------------------------------
    // Écriture
    // ------------------------------------------------------------------

    // Crée un compte ; renvoie vrai si l'insertion a réussi
    public function creer(array $d, string $motDePasse): bool
    {
        // Double sécurité
        if ($this->pseudoExiste($d['pseudo']) || $this->mailExiste($d['mail'])) {
            return false;
        }

        // Calcul du prochain id
        $pdoStatement = $this->pdo->query("SELECT MAX(id_utilisateur) FROM " . PREFIXE_TABLE . "UTILISATEUR");
        $maxId = $pdoStatement->fetchColumn();
        $nouvelId = $maxId ? (int) $maxId + 1 : 1;

        // Case newsletter cochée ?
        $inscritNewsletter = !empty($d['newsletter']);

        $sql = "INSERT INTO " . PREFIXE_TABLE . "UTILISATEUR
                (id_utilisateur, avatar, etablissement, mail, mdp, nom, prenom, pseudo, role, solde_pieces, newsletter, date_newsletter)
                VALUES
                (:id_utilisateur, :avatar, :etablissement, :mail, :mdp, :nom, :prenom, :pseudo, :role, :solde_pieces, :newsletter, :date_newsletter)";

        $pdoStatement = $this->pdo->prepare($sql);

        return $pdoStatement->execute([
            ':id_utilisateur'  => $nouvelId,
            ':avatar'          => 'default.png',
            ':etablissement'   => $d['etablissement'] ?? 1,
            ':mail'            => strtolower(trim($d['mail'])),
            ':mdp'             => password_hash($motDePasse, PASSWORD_DEFAULT),
            ':nom'             => $d['nom'],
            ':prenom'          => $d['prenom'],
            ':pseudo'          => $d['pseudo'],
            ':role'            => $d['role'],
            ':solde_pieces'    => 0,
            ':newsletter'      => $inscritNewsletter ? 1 : 0,
            ':date_newsletter' => $inscritNewsletter ? date('Y-m-d H:i:s') : null, // preuve du consentement (RGPD)
        ]);
    }

    // Inscrit / désinscrit de la newsletter
    public function majNewsletter(int $idUtilisateur, bool $inscrit): bool
    {
        $sql = "UPDATE " . PREFIXE_TABLE . "UTILISATEUR
                SET newsletter = :newsletter, date_newsletter = :date_newsletter
                WHERE id_utilisateur = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        return $pdoStatement->execute([
            ':newsletter'      => $inscrit ? 1 : 0,
            ':date_newsletter' => $inscrit ? date('Y-m-d H:i:s') : null, // date effacée à la désinscription
            ':id'              => $idUtilisateur,
        ]);
    }

    // Change le mot de passe (haché)
    public function modifierMotDePasse(int $id, string $nouveauMdp): bool
    {
        $sql = "UPDATE " . PREFIXE_TABLE . "UTILISATEUR SET mdp = :mdp WHERE id_utilisateur = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        return $pdoStatement->execute([
            ':mdp' => password_hash($nouveauMdp, PASSWORD_DEFAULT),
            ':id'  => $id,
        ]);
    }

    // Ajoute des pièces au solde (COALESCE car solde_pieces peut être NULL)
    public function ajouterPieces(int $idUtilisateur, int $nombre): bool
    {
        $sql = "UPDATE " . PREFIXE_TABLE . "UTILISATEUR
                SET solde_pieces = COALESCE(solde_pieces, 0) + :nb
                WHERE id_utilisateur = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        return $pdoStatement->execute([':nb' => $nombre, ':id' => $idUtilisateur]);
    }

    // Supprime un compte
    public function supprimer(int $id): bool
    {
        $sql = "DELETE FROM " . PREFIXE_TABLE . "UTILISATEUR WHERE id_utilisateur = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        return $pdoStatement->execute([':id' => $id]);
    }
}
