<?php
/**
 * Sessions PHP rangées en base (table `sessions`) au lieu de fichiers : en ligne, le conteneur Render repart de zéro
 * à chaque déploiement ou mise en veille, et les fichiers de session disparaissaient avec lui (déconnexion forcée).
 * Chargé avant toute page par auto_prepend_file (Dockerfile) : le code du cours (auth/) en profite sans modification.
 * La connexion n'est ouverte qu'au premier session_start() de la requête.
 */
final class SessionBdd implements SessionHandlerInterface
{
    private ?PDO $bdd = null;

    /** @param Closure(): PDO $connexion */
    public function __construct(private Closure $connexion) {}

    private function bdd(): PDO
    {
        if (!$this->bdd) {
            $this->bdd = ($this->connexion)();
            $this->bdd->exec('CREATE TABLE IF NOT EXISTS sessions (id VARCHAR(128) PRIMARY KEY, donnees MEDIUMBLOB NOT NULL, maj INT NOT NULL, INDEX (maj))');
        }
        return $this->bdd;
    }

    public function open(string $chemin, string $nom): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $stmt = $this->bdd()->prepare('SELECT donnees FROM sessions WHERE id = ?');
        $stmt->execute([$id]);
        return (string) $stmt->fetchColumn();
    }

    public function write(string $id, string $donnees): bool
    {
        return $this->bdd()->prepare('REPLACE INTO sessions (id, donnees, maj) VALUES (?, ?, ?)')->execute([$id, $donnees, time()]);
    }

    public function destroy(string $id): bool
    {
        return $this->bdd()->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]);
    }

    public function gc(int $duree): int|false
    {
        $stmt = $this->bdd()->prepare('DELETE FROM sessions WHERE maj < ?');
        $stmt->execute([time() - $duree]);
        return $stmt->rowCount();
    }
}
