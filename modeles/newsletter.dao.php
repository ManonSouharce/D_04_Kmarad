<?php

require_once __DIR__ . '/newsletter.class.php';

/**
 * DAO newsletter : stockage dans un fichier JSON situé HORS de la racine web
 * (dossier "data" au-dessus du projet). Verrou de fichier pour éviter
 * les écritures simultanées.
 */
class NewsletterDao
{
    private string $chemin;

    public function __construct(?string $chemin = null)
    {
        $this->chemin = $chemin ?? dirname(__DIR__, 2) . '/data/newsletter.json';
    }

    /** Lecture-modification-écriture atomique. $fn reçoit la liste par référence. */
    private function modifier(callable $fn)
    {
        $dossier = dirname($this->chemin);
        if (!is_dir($dossier) && !mkdir($dossier, 0750, true) && !is_dir($dossier)) {
            throw new RuntimeException('Dossier de données inaccessible.');
        }

        $f = fopen($this->chemin, 'c+');
        if ($f === false) {
            throw new RuntimeException('Fichier de données inaccessible.');
        }

        try {
            flock($f, LOCK_EX);
            $contenu = stream_get_contents($f);
            $liste = $contenu ? (json_decode($contenu, true) ?? []) : [];

            $resultat = $fn($liste);

            rewind($f);
            ftruncate($f, 0);
            fwrite($f, json_encode(array_values($liste), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($f);
            return $resultat;
        } finally {
            flock($f, LOCK_UN);
            fclose($f);
        }
    }

    private function lire(): array
    {
        if (!is_file($this->chemin)) {
            return [];
        }
        $f = fopen($this->chemin, 'r');
        flock($f, LOCK_SH);
        $contenu = stream_get_contents($f);
        flock($f, LOCK_UN);
        fclose($f);
        return $contenu ? (json_decode($contenu, true) ?? []) : [];
    }

    public function trouverParEmail(string $email): ?Newsletter
    {
        $email = strtolower(trim($email));
        foreach ($this->lire() as $d) {
            if ($d['email'] === $email) {
                return Newsletter::fromArray($d);
            }
        }
        return null;
    }

    /** Retourne false si l'email est déjà inscrit. */
    public function inscrire(Newsletter $n): bool
    {
        return $this->modifier(function (array &$liste) use ($n) {
            foreach ($liste as $d) {
                if ($d['email'] === $n->getEmail()) {
                    return false;
                }
            }
            $liste[] = $n->toArray();
            return true;
        });
    }

    /** Désinscription = suppression réelle des données. */
    public function supprimerParToken(string $token): bool
    {
        return $this->modifier(function (array &$liste) use ($token) {
            foreach ($liste as $i => $d) {
                if (hash_equals($d['token'], $token)) {
                    unset($liste[$i]);
                    return true;
                }
            }
            return false;
        });
    }

    public function supprimerParEmail(string $email): bool
    {
        $email = strtolower(trim($email));
        return $this->modifier(function (array &$liste) use ($email) {
            foreach ($liste as $i => $d) {
                if ($d['email'] === $email) {
                    unset($liste[$i]);
                    return true;
                }
            }
            return false;
        });
    }
}
