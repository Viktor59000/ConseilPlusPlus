<?php
/**
 * services-annexes.php — Les services du cabinet qui ne relèvent pas du guichet, réunis sur un tableau d'affichage :
 * le conseil du jour (le seul service ouvert sans rendez-vous), puis une ligne par service avec son responsable et
 * son état. Le menu reste ainsi resserré (Le Guichet, Le Petit Moyen, Services annexes, Mon dossier).
 * Styles : css/v2/pages/annexes.css.
 */
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/gabarit.php';
require_once __DIR__ . '/includes/tirage.php';
require_once __DIR__ . '/includes/textes.php';

$conseil = tirer_conseil($bdd);

// [adresse, service, responsable, état, ouvert ?] — « fermé » ne ferme rien : la porte reste ouverte pendant les travaux
$services = [
    ['cabinet.php', 'Le Personnel', 'Bertrand, à l\'accueil', 'Ouvert, sept agents présents', true],
    ['petit-moyen.php', 'Le Petit Moyen', 'La bibliothèque', 'Ouvert, un mot nouveau chaque jour', true],
    ['consultation.php', 'La consultation', 'L\'intelligence artificielle moyenne', 'Ouvert sur compte, verdict garanti', true],
    ['contact.php', 'Demander un conseil', 'Un conseiller', 'Ouvert, réponse par email sous un jour ouvré moyen', true],
    ['standard.php', 'Le standard', 'Mireille', 'En ligne, musique d\'attente comprise', true],
    ['messmerde.php', 'Expériences et horoscope', 'Messmerde', 'Fermé pour réorganisation. Il l\'avait prévu', false],
    ['stagiaire.php', 'Questions pour un stagiaire', 'Le stagiaire', 'Ouvert, réponses fausses garanties', true],
    ['duel.php', 'Le Duel', 'Le conseiller moyen', 'Fermé pour réorganisation. Entrez quand même', false],
    ['diagnostic.php', 'Quel client êtes-vous ?', 'Le conseiller moyen', 'Ouvert, résultat connu d\'avance', true],
    ['attestation.php', 'Documents officiels', 'Le doyen', 'Ouvert, tampon encré ce matin', true],
    ['feuilleton.php', 'Le feuilleton', 'La troupe du cabinet', 'Un épisode par semaine', true],
    ['application.php', 'L\'application', 'Le service mobile', 'Ouvert, même hors ligne', true],
];

page_debut([
    'titre' => 'Services annexes',
    'description' => 'Les services annexes du cabinet ConseilPlus+ : le conseil du jour, le standard de Mireille, Messmerde, le Duel, le stagiaire et les documents officiels.',
    'page' => 'annexes',
    'css' => ['css/v2/pages/annexes.css'],
    'scripts' => ['js/conseil.js', 'js/partage.js'],
]);
?>
<section class="ecran annexes-entete" data-enter aria-labelledby="annexes-titre">
  <div class="conteneur grille annexes-conseil">
    <div class="annexes-conseil__texte">
      <h1 id="annexes-titre">Services annexes</h1>
      <p class="chapeau">Tout ce qui ne passe pas par le guichet. Le conseil du jour, d'abord : le seul service ouvert sans rendez-vous, et sans rapport avec votre problème.</p>
      <p class="annexes-conseil__mention"><?= e(texte_hasard('mentions')) ?></p>
    </div>
    <div class="annexes-conseil__fiche" id="conseil">
      <?= fiche_conseil($conseil, [
          'titre' => 'Conseil du jour', 'niveau' => 2,
          'actions_html' => bouton('Un autre conseil', 'services-annexes.php#conseil', ['taille' => 'compacte', 'attributs' => ['data-autre-conseil' => '#conseil-du-jour']])
              . bouton('Partager le conseil', null, ['type' => 'button', 'variante' => 'secondaire', 'taille' => 'compacte',
                  'attributs' => ['data-partager' => 'conseil', 'data-source' => '#conseil-du-jour', 'hidden' => true]]),
      ]) ?>
    </div>
  </div>
</section>

<section class="ecran ecran--papier" id="tableau" aria-labelledby="tableau-titre">
  <div class="conteneur">
    <div class="ecran__tete">
      <h2 id="tableau-titre">Le tableau d'affichage</h2>
      <p class="chapeau">Un service, un responsable, un état. Les services « fermés pour réorganisation » restent ouverts pendant les travaux, qui ne commenceront pas.</p>
    </div>
    <ul class="affichage">
<?php foreach ($services as [$adresse, $nom, $responsable, $etat, $ouvert]): ?>
      <li class="affichage__ligne">
        <a class="affichage__service" href="<?= e($adresse) ?>"><?= e($nom) ?></a>
        <span class="affichage__responsable"><?= e($responsable) ?></span>
        <span class="affichage__etat<?= $ouvert ? '' : ' affichage__etat--ferme' ?>"><?= e($etat) ?></span>
      </li>
<?php endforeach; ?>
    </ul>
  </div>
</section>
<?php page_fin(); ?>
