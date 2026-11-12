<?php

class Message{

    private int|null $id;
    private DateTime|null $date;
    private Profil|null $expediteur;
    private Salon|null $salon;
    private string|null $contenu;

    public function __construct(?int $id = null, ?DateTime $date = null, ?Profil $expediteur = null, ?Salon $salon = null, ?string $contenu = null){
        $this->id = $id;
        $this->date = $date;
        $this->expediteur = $expediteur;
        $this->salon = $salon;
        $this->contenu = $contenu;
    }

    public function getId(): ?int{
        return $this->id;
    }

    public function setId(?int $id): void{
        $this->id = $id;
    }

    public function getDate(): ?DateTime{
        return $this->date;
    }

    public function setDate(?DateTime $date): void{
        $this->date = $date;
    }

    public function getExpediteur(): ?Profil{
        return $this->expediteur;
    }

    public function setExpediteur(?Profil $expediteur): void{
        $this->expediteur = $expediteur;
    }

    public function getSalon(): ?Salon{
        return $this->salon;
    }

    public function setSalon(?Salon $salon): void{
        $this->salon = $salon;
    }

    public function getContenu(): ?string{
        return $this->contenu;
    }

    public function setContenu(?string $contenu): void{
        $this->contenu = $contenu;
    }

}

?>