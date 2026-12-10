<?php

class UtilisateurDao
{
    private PDO $pdo;

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;
    }

    public function trouverParPseudo(string $pseudo): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM UTILISATEUR WHERE pseudo = :pseudo LIMIT 1');
        $stmt->execute(['pseudo' => $pseudo]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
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
        $stmt->execute(['mail' => strtolower(trim($mail))]);
        return (bool) $stmt->fetch();
    }

    public function trouverEtablissementParMail(string $mail): ?array
    {
        $domaine = strtolower(substr(strrchr($mail, '@'), 1));

        $stmt = $this->pdo->query('SELECT * FROM ETABLISSEMENT');
        $etablissements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($etablissements as $e) {
            if (isset($e['domaine_mail'])) {
                $d = strtolower($e['domaine_mail']);
                if ($domaine === $d || substr($domaine, -(strlen($d) + 1)) === '.' . $d) {
                    return $e;
                }
            }
        }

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

        $stmtMaxId = $this->pdo->query('SELECT MAX(id_utilisateur) FROM UTILISATEUR');
        $maxId = $stmtMaxId->fetchColumn();
        $nouvelId = $maxId ? (int) $maxId + 1 : 1;

        $inscritNewsletter = !empty($d['newsletter']);

        $sql = "INSERT INTO UTILISATEUR 
                (id_utilisateur, avatar, etablissement, mail, mdp, nom, prenom, pseudo, role, solde_pieces, newsletter, date_newsletter) 
                VALUES 
                (:id_utilisateur, :avatar, :etablissement, :mail, :mdp, :nom, :prenom, :pseudo, :role, :solde_pieces, :newsletter, :date_newsletter)";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id_utilisateur'  => $nouvelId,
            'avatar'          => 'default.png',
            'etablissement'   => $d['etablissement'] ?? 1,
            'mail'            => strtolower(trim($d['mail'])),
            'mdp'             => password_hash($motDePasse, PASSWORD_DEFAULT),
            'nom'             => $d['nom'],
            'prenom'          => $d['prenom'],
            'pseudo'          => $d['pseudo'],
            'role'            => $d['role'],
            'solde_pieces'    => 0,
            'newsletter'      => $inscritNewsletter ? 1 : 0,
            'date_newsletter' => $inscritNewsletter ? date('Y-m-d H:i:s') : null,
        ]);
    }

    public function majNewsletter(int $idUtilisateur, bool $inscrit): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE UTILISATEUR SET newsletter = :newsletter, date_newsletter = :date_newsletter WHERE id_utilisateur = :id'
        );

        return $stmt->execute([
            'newsletter'      => $inscrit ? 1 : 0,
            'date_newsletter' => $inscrit ? date('Y-m-d H:i:s') : null,
            'id'              => $idUtilisateur,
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