<?php
    class Controller
    {
        protected PDO $pdo;
        protected \Twig\Loader\FilesystemLoader $loader;
        protected \Twig\Environment $twig;
        protected ?array $get = null;
        protected ?array $post = null;

    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        
        $this->pdo = Bd::getInstance()->getConnexion();
        $this->loader = $loader;
        $this->twig = $twig;
        if (!empty($_GET)) {
            $this->get = $_GET;
        }
        if (!empty($_POST)) {
            $this->post = $_POST;
        }
    }

    public function call(string $methode)
    {
        if (!method_exists($this, $methode)) {
            throw new Exception("La méthode $methode n'existe pas dans le contrôleur " . static::class);
        }

        $reflexion = new ReflectionMethod($this, $methode); // Reflection = permet d'inspecter la méthode, si elle est publique ou alors où est ce qu'elle est déclaréee
        if (!$reflexion->isPublic() || $reflexion->getDeclaringClass()->getName() == Controller::class || $reflexion->isConstructor()) {
            throw new Exception("La méthode $methode n'est pas accessible");
        }

        return $this->$methode();
    }

    protected function rediriger(string $controleur, string $methode, array $params = [])
    {
        $url = 'index.php?' . http_build_query(['controleur' => $controleur, 'methode' => $methode] + $params);
        header('Location: ' . $url);
        exit;
    }


    protected function donneesSidebar(): array
    {
        if (!estConnecte()) {
            return ['salons' => [], 'salonsRejoignables' => []];
        }
        $salonDao = new SalonDAO($this->pdo);
        return[
            'salons' => $salonDao->findByUtilisateur((int) $_SESSION['user_id']),
            'salonsRejoignables' => $salonDao->findRejoignables((int) $_SESSION['user_id'], (int) ($_SESSION['id_etablissement'] ?? 0)),
            'jetonSidebar' => $_SESSION['jeton'] ?? null, // à modifier dans le futur pour que ce soit plus propre, mais pour l'instant c'est suffisant
        ];
    }
 
    protected function estPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }


    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    public function setPdo(PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    public function getLoader(): \Twig\Loader\FilesystemLoader
    {
        return $this->loader;
    }

    public function setLoader(\Twig\Loader\FilesystemLoader $loader): void
    {
        $this->loader = $loader;
    }

    public function getTwig(): \Twig\Environment
    {
        return $this->twig;
    }

    public function setTwig(\Twig\Environment $twig): void
    {
        $this->twig = $twig;
    }

    public function getGet(): ?array
    {
        return $this->get;
    }

    public function setGet(?array $get): void
    {
        $this->get = $get;
    }

    public function getPost(): ?array
    {
        return $this->post;
    }

    public function setPost(?array $post): void
    {
        $this->post = $post;
    }
}