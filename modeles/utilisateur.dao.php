<?php

class UtilisateurDao
{
    private PDO $pdo;

    public function __construct()
    {
        // On récupère la connexion PDO créée dans include.php
        global $pdo;
        $this->pdo = $pdo;
    }

    public function trouverParPseudo(string $pseudo): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM UTILISATEUR WHERE pseudo = :pseudo LIMIT 1');
        $stmt->execute(['pseudo' => $pseudo]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function trouverParEmail(string $mail): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM UTILISATEUR WHERE mail = :mail LIMIT 1');
        $stmt->execute(['mail' => strtolower(trim($mail))]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function trouverParId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM UTILISATEUR WHERE id_utilisateur = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function pseudoExiste(string $pseudo): bool
    {
        return $this->trouverParPseudo($pseudo) !== null;
    }

    public function mailExiste(string $mail): bool
    {
        $stmt = $this->pdo->prepare('SELECT id_utilisateur FROM UTILISATEUR WHERE mail = :mail LIMIT 1');
        $stmt->execute(['mail' => strtolower($mail)]);
        return (bool) $stmt->fetch();
    }

    public function trouverEtablissementParMail(string $mail): ?array
    {
        // On récupère le domaine du mail (ex: univ-pau.fr)
        $domaine = strtolower(substr(strrchr($mail, '@'), 1));
        
        // On interroge la table ETABLISSEMENT
        $stmt = $this->pdo->query('SELECT * FROM ETABLISSEMENT');
        $etablissements = $stmt->fetchAll();

        foreach ($etablissements as $e) {
            if (isset($e['domaine_mail'])) { 
                $d = strtolower($e['domaine_mail']);
                if ($domaine === $d || substr($domaine, -(strlen($d) + 1)) === '.' . $d) {
                    return $e;
                }
            }
        }
        
        // si la table ETABLISSEMENT est vide pour le moment
        if ($domaine === 'univ-pau.fr' || $domaine === 'etud.univ-pau.fr') {
            return ['id_etablissement' => 1, 'nom' => 'UPPA'];
        }

        return null;
    }

    public function creer(array $d, string $motDePasse): bool
    {
        if ($this->pseudoExiste($d['pseudo']) || $this->mailExiste($d['mail'])) {
            return false;
        }

        // Calcul manuel du nouvel identifiant (car pas d'AUTO_INCREMENT dans la BD)
        $stmtMaxId = $this->pdo->query('SELECT MAX(id_utilisateur) FROM UTILISATEUR');
        $maxId = $stmtMaxId->fetchColumn();
        $nouvelId = $maxId ? (int) $maxId + 1 : 1;

        $sql = "INSERT INTO UTILISATEUR 
                (id_utilisateur, avatar, etablissement, mail, mdp, nom, prenom, pseudo, role, solde_pieces) 
                VALUES 
                (:id_utilisateur, :avatar, :etablissement, :mail, :mdp, :nom, :prenom, :pseudo, :role, :solde_pieces)";

        $stmt = $this->pdo->prepare($sql);
        
        return $stmt->execute([
            'id_utilisateur' => $nouvelId,
            'avatar'         => 'default.png',
            'etablissement'  => $d['etablissement'] ?? 1,
            'mail'           => strtolower($d['mail']),
            'mdp'            => password_hash($motDePasse, PASSWORD_DEFAULT),
            'nom'            => $d['nom'],
            'prenom'         => $d['prenom'],
            'pseudo'         => $d['pseudo'],
            'role'           => $d['role'],
            'solde_pieces'   => 0
        ]);
    }

    public function modifierMotDePasse(int $id, string $nouveauMdp): bool
    {
        $stmt = $this->pdo->prepare('UPDATE UTILISATEUR SET mdp = :mdp WHERE id_utilisateur = :id');
        return $stmt->execute([
            'mdp' => password_hash($nouveauMdp, PASSWORD_DEFAULT),
            'id'  => $id
        ]);
    }

    public function supprimer(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM UTILISATEUR WHERE id_utilisateur = :id');
        return $stmt->execute(['id' => $id]);
    }
}