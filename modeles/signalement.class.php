<?php

class Signalement{

    private int|null $id;
    private Profil|null $signaleur;
    private Profil|null $signale;
    private Message|null $message;
    private string|null $contenu_du_signalement;

    public function __construct(?int $id = null, ?Profil $signaleur = null, ?Profil $signale = null, ?Message $message = null, ?string $contenu_du_signalement = null){
        $this->id = $id;
        $this->signaleur = $signaleur;
        $this->signale = $signale;
        $this->message = $message;
        $this->contenu_du_signalement = $contenu_du_signalement;
    }

    public function getId(): ?int{
        return $this->id;
    }

    public function setId(?int $id): void{
        $this->id = $id;
    }

    public function getSignaleur(): ?Profil{
        return $this->signaleur;
    }

    public function setSignaleur(?Profil $signaleur): void{
        $this->signaleur = $signaleur;
    }

    public function getSignale(): ?Profil{
        return $this->signale;
    }

    public function setSignale(?Profil $signale): void{
        $this->signale = $signale;
    }

    public function getMessage(): ?Message{
        return $this->message;
    }

    public function setMessage(?Message $message): void{
        $this->message = $message;
    }

    public function getContenuDuSignalement(): ?string{
        return $this->contenu_du_signalement;
    }

    public function setContenuDuSignalement(?string $contenu_du_signalement): void{
        $this->contenu_du_signalement = $contenu_du_signalement;
    }

}