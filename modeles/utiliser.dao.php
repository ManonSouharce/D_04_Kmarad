<?php
// =====================================================================
// UtiliserDAO : table d'association UTILISER (utilisateur <-> salon).
// Nouvelles méthodes estInscrit() et quitter() : elles remplacent quitterSalon.php
// (où les noms de paramètres SQL ne correspondaient pas -> erreur PDO).
// =====================================================================

class UtiliserDAO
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

    public function estInscrit(int $idUtilisateur, int $idSalon): bool
    {
        $sql = "SELECT COUNT(*) FROM UTILISER WHERE id_utilisateur = :user AND id_salon = :salon";
        $stmt = $this->pdo->prepare($sql);
        // Les clés (:user, :salon) correspondent EXACTEMENT aux marqueurs de la requête
        $stmt->execute([':user' => $idUtilisateur, ':salon' => $idSalon]);
        // COUNT(*) > 0 -> inscrit
        return (int) $stmt->fetchColumn() > 0;
    }


    public function rejoindreSalon(int $idUtilisateur, int $idSalon): void
    {
        if ($this->estInscrit($idUtilisateur, $idSalon)) {
            return;
        }
        $sql = "INSERT INTO UTILISER (id_utilisateur, id_salon) VALUES (:user, :salon)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user' => $idUtilisateur, ':salon' => $idSalon]);
    }

 
    public function quitter(int $idUtilisateur, int $idSalon): bool
    {
        $sql = "DELETE FROM UTILISER WHERE id_utilisateur = :user AND id_salon = :salon";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':user' => $idUtilisateur, ':salon' => $idSalon]);
        // TODO (déjà noté dans votre code) : supprimer les salons qui n'ont plus aucun membre
        // (trigger SQL ou code ici).
    }
}
