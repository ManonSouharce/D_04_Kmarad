<?php
/**
 * Classe métier Utilisateur (remplace l'ancienne classe Profil).
 * Un objet Utilisateur = une ligne de la table UTILISATEUR.
 * Aucune requête SQL ici : le SQL est dans UtilisateurDAO.
 */
class Utilisateur
{
    private int|null $id;
    private string|null $pseudo;
    private string|null $nom;
    private string|null $prenom;
    private string|null $email;          // colonne "mail"
    private int|null $solde;             // colonne "solde_pieces"
    private int|null $etablissement;     // colonne "etablissement" (id de l'établissement)
    private string|null $role;
    private string|null $mdp;            // mot de passe haché
    private string|null $avatar;
    private bool $newsletter;            // colonne "newsletter" (0 / 1)
    private string|null $dateNewsletter; // colonne "date_newsletter" (preuve du consentement)

    public function __construct(
        ?int $id = null,
        ?string $pseudo = null,
        ?string $nom = null,
        ?string $prenom = null,
        ?string $email = null,
        ?int $solde = null,
        ?int $etablissement = null,
        ?string $mdp = null,
        ?string $role = null,
        ?string $avatar = null,
        bool $newsletter = false,
        ?string $dateNewsletter = null
    ) {
        $this->id = $id;
        $this->pseudo = $pseudo;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->email = $email;
        $this->solde = $solde;
        $this->etablissement = $etablissement;
        $this->mdp = $mdp;
        $this->role = $role;
        $this->avatar = $avatar;
        $this->newsletter = $newsletter;
        $this->dateNewsletter = $dateNewsletter;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(?string $pseudo): void
    {
        $this->pseudo = $pseudo;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): void
    {
        $this->nom = $nom;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): void
    {
        $this->prenom = $prenom;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): void
    {
        $this->email = $email;
    }

    public function getSolde(): ?int
    {
        return $this->solde;
    }

    public function setSolde(?int $solde): void
    {
        $this->solde = $solde;
    }

    public function getEtablissement(): ?int
    {
        return $this->etablissement;
    }

    public function setEtablissement(?int $etablissement): void
    {
        $this->etablissement = $etablissement;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(?string $role): void
    {
        $this->role = $role;
    }

    public function getMdp(): ?string
    {
        return $this->mdp;
    }

    public function setMdp(?string $mdp): void
    {
        $this->mdp = $mdp;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): void
    {
        $this->avatar = $avatar;
    }

    public function getNewsletter(): bool
    {
        return $this->newsletter;
    }

    public function setNewsletter(bool $newsletter): void
    {
        $this->newsletter = $newsletter;
    }

    public function getDateNewsletter(): ?string
    {
        return $this->dateNewsletter;
    }

    public function setDateNewsletter(?string $dateNewsletter): void
    {
        $this->dateNewsletter = $dateNewsletter;
    }
}
