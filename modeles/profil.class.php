<?php

class Profil{
    private int|null $id;
    private string|null $pseudo;
    private string|null $nom;
    private string|null $prenom;
    private string|null $email;

    public function __construct(?int $id = null, ?string $pseudo = null, ?string $nom = null, ?string $prenom = null, ?string $email = null){
        $this->id = $id;
        $this->pseudo = $pseudo;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->email = $email;
    }

    public function getId(): ?int{
        return $this->id;
    }

    public function setId(?int $id): void{
        $this->id = $id;
    }

    public function getPseudo(): ?string{
        return $this->pseudo;
    }

    public function setPseudo(?string $pseudo): void{
        $this->pseudo = $pseudo;
    }

    public function getNom(): ?string{
        return $this->nom;
    }

    public function setNom(?string $nom): void{
        $this->nom = $nom;
    }

    public function getPrenom(): ?string{
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): void{
        $this->prenom = $prenom;
    }

    public function getEmail(): ?string{
        return $this->email;
    }

    public function setEmail(?string $email): void{
        $this->email = $email;
    }

}

