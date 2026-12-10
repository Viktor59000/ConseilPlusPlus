<?php
/**
 * e() : l'échappement HTML de tout le projet (site et Bureau). Chargé par includes/ui/ui.php.
 * Les champs, alertes et messages d'erreur des formulaires sont des composants : includes/ui/champs.php (champ())
 * et includes/ui/blocs.php (bloc_alerte()). Convention des erreurs : tableau [nom du champ => message].
 */

/** Texte échappé pour le HTML (mêmes options que htmlspecialchars() par défaut). */
function e(?string $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
