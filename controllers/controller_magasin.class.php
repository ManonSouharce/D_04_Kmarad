<?php


class ControllerMagasin extends Controller
{
    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        parent::__construct($twig, $loader);
    }

    // Liste des articles  (ex-magasin.php, qui recréait son propre PDO)
    public function lister(): void
    {
        exigerConnexion();

        $cosmetiqueDao = new CosmetiqueDAO($this->getPdo());

        $template = $this->getTwig()->load('magasin.html.twig');
        $articles = $cosmetiqueDao->findAllAvecCategorie(); // id, nom, prix, categorie
        echo $template->render($this->donneesSidebar() + [
            'articles'   => $articles,
            // Liste des catégories sans doublon pour les onglets de filtre (maquette M12)
            'categories' => array_values(array_unique(array_column($articles, 'categorie'))),
            'menu'       => 'magasin',
        ]);
    }

    public function afficher(): void
        {
            exigerConnexion();

            $cosmetiqueDao = new CosmetiqueDAO($this->getPdo());
            // Article demandé, ou null s'il n'existe pas
            $article = $cosmetiqueDao->find((int) ($_GET['id'] ?? 0));

            // Article inexistant : retour au magasin
            if ($article === null) {
                $this->rediriger('magasin', 'lister');
            }

            $template = $this->getTwig()->load('article.html.twig');
            echo $template->render($this->donneesSidebar() + [
                'article' => $article, // objet Cosmetique
                'menu'    => 'magasin',
            ]);
        }
    }    