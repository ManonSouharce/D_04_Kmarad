<?php

/**
 * DAO utilisateur : stockage dans un fichier JSON, comme NewsletterDao.
 * Le fichier est placé dans le dossier "data" au niveau du dossier personnel
 * (AU-DESSUS de WWW), donc non accessible depuis le navigateur.
 * Les mots de passe sont stockés hashés (password_hash), jamais en clair.
 */
class UtilisateurDao
{
    private string $chemin;

    // ADAPTE : remplace la table "etablissement" tant qu'il n'y a pas de base MySQL.
    // Un mail est accepté si son domaine est égal à domaine_mail ou en est un sous-domaine
    // (ex : "univ-pau.fr" accepte aussi "etud.univ-pau.fr").
    private const ETABLISSEMENTS = [
        ['id_etablissement' => 1, 'nom_etablissement' => 'Université de Pau et des Pays de l\'Adour', 'domaine_mail' => 'univ-pau.fr'],
        // ['id_etablissement' => 99, 'nom_etablissement' => 'TEST', 'domaine_mail' => 'univ-exemple.fr'],
    ];

    public function __construct(?string $chemin = null)
    {
        // dirname(__DIR__, 3) = dossier personnel (au-dessus de WWW)
        $this->chemin = $chemin ?? dirname(__DIR__, 3) . '/data/utilisateurs.json';
    }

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

    private function minuscule(string $s): string
    {
        return mb_strtolower(trim($s));
    }

    private function existe(string $champ, string $valeur): bool
    {
        $valeur = $this->minuscule($valeur);
        foreach ($this->lire() as $u) {
            if ($this->minuscule($u[$champ]) === $valeur) {
                return true;
            }
        }
        return false;
    }

    public function trouverParIdentifiant(string $identifiant): ?array
    {
        $identifiant = $this->minuscule($identifiant);
        foreach ($this->lire() as $u) {
            if ($this->minuscule($u['identifiant']) === $identifiant) {
                return $u;
            }
        }
        return null;
    }

    public function trouverEtablissementParMail(string $mail): ?array
    {
        $domaine = strtolower(substr(strrchr($mail, '@'), 1));
        foreach (self::ETABLISSEMENTS as $e) {
            $d = strtolower($e['domaine_mail']);
            if ($domaine === $d || substr($domaine, -(strlen($d) + 1)) === '.' . $d) {
                return $e;
            }
        }
        return null;
    }

    public function mailExiste(string $mail): bool { return $this->existe('mail', $mail); }
    public function pseudoExiste(string $pseudo): bool { return $this->existe('pseudo', $pseudo); }
    public function identifiantExiste(string $id): bool { return $this->existe('identifiant', $id); }

    /**
     * Retourne false si identifiant, pseudo ou mail existent déjà.
     * Le rôle n'est PAS un paramètre : tout compte créé ici est 'etudiant'.
     */
    public function creer(array $d, string $motDePasse): bool
    {
        return $this->modifier(function (array &$liste) use ($d, $motDePasse) {
            foreach ($liste as $u) {
                if ($this->minuscule($u['identifiant']) === $this->minuscule($d['identifiant'])
                    || $this->minuscule($u['pseudo']) === $this->minuscule($d['pseudo'])
                    || $this->minuscule($u['mail']) === $this->minuscule($d['mail'])) {
                    return false;
                }
            }
            $liste[] = [
                'id_utilisateur'     => $liste ? max(array_column($liste, 'id_utilisateur')) + 1 : 1,
                'identifiant'        => $d['identifiant'],
                'mot_de_passe'       => password_hash($motDePasse, PASSWORD_DEFAULT),
                'pseudo'             => $d['pseudo'],
                'nom'                => $d['nom'],
                'prenom'             => $d['prenom'],
                'mail'               => $this->minuscule($d['mail']),
                'role'               => 'etudiant',
                'solde_pieces'       => 0,
                'date_creation'      => date('Y-m-d H:i:s'),
                'derniere_connexion' => null,
                'id_etablissement'   => $d['id_etablissement'],
            ];
            return true;
        });
    }

    public function majConnexion(int $id): void
    {
        $this->modifier(function (array &$liste) use ($id) {
            foreach ($liste as $i => $u) {
                if ($u['id_utilisateur'] === $id) {
                    $liste[$i]['derniere_connexion'] = date('Y-m-d H:i:s');
                    return true;
                }
            }
            return false;
        });
    }

    public function supprimer(int $id): void
    {
        $this->modifier(function (array &$liste) use ($id) {
            foreach ($liste as $i => $u) {
                if ($u['id_utilisateur'] === $id) {
                    unset($liste[$i]);
                    return true;
                }
            }
            return false;
        });
    }
}
