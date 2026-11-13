<?php

class MessageDAO {

    private PDO $pdo;

    public function __construct(PDO $pdo){
        $this->pdo = $pdo;
    }

    public function setPDO(PDO $pdo): void{
        $this->pdo = $pdo;
    }

    public function getPDO(): PDO{
        return $this->pdo;
    }

    public function hydrate(array $data): Message{
        $message = new Message();
        $message->setId($data['id_message']);
        $message->setContenu($data['contenu']);
        $message->setDate($data['date_publication']);
        $message->setExpediteur($data['utilisateur']);
        $message->setSalon($data['salon']);
        return $message;
    }

    public function hydrateAll(array $data): array{
        $messages = [];
        foreach($data as $row){
            $messages[] = $this->hydrate($row);
        }
        return $messages;
    }

    public function find(int $id): ?Message{
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "MESSAGE WHERE id_message = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute(array(':id' => $id));
        $pdoStatement->setFetchMode(PDO::FETCH_CLASS | PDO::FETCH_PROPS_LATE, 'Message');
        $data = $pdoStatement->fetch();
        return $this->hydrate($data);
    }

    public function findAll(): array{
        $sql = "SELECT * FROM " . PREFIXE_TABLE . "MESSAGE";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $data = $pdoStatement->fetchAll();
        return $this->hydrateAll($data);
    }
}