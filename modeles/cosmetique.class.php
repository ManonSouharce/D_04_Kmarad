<?php

class Cosmetique{

    private int|null $id;
    private string|null $nom;
    private int|null $prix;
    private Categorie|null $categorie;

    public function __construct(?int $id = null, ?string $nom = null, ?int $prix = null, ?Categorie $categorie = null){
        $this->id = $id;
        $this->nom = $nom;
        $this->prix = $prix;
        $this->categorie = $categorie;
    }

    public function getId(): ?int{
        return $this->id;
    }

    public function setId(?int $id): void{
        $this->id = $id;
    }

    public function getNom(): ?string{
        return $this->nom;
    }

    public function setNom(?string $nom): void{
        $this->nom = $nom;
    }

    public function getPrix(): ?int{
        return $this->prix;
    }

    public function setPrix(?int $prix): void{
        $this->prix = $prix;
    }

    public function getCategorie(): ?Categorie{
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): void{
        $this->categorie = $categorie;
    }


}

?>