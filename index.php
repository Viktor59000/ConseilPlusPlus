<?php
/**
 * index.php — Le Hall (accueil du Guichet) : la démonstration en trois temps.
 * 1. Le héros : prendre un numéro (le ticket lit la vraie file des rendez-vous).
 * 2. Un dossier, deux exemplaires : le dernier rendez-vous déposé, vu par le client (site) et par le registre du
 *    cabinet (Le Bureau), avec entre les deux le circuit du dossier, coché selon son statut réel (qui reflète les
 *    appels à l'API : dépôt, relève, décision, purge). Rien de personnel n'est affiché. Tout le texte reste dans le rôle.
 * 3. Les horaires du guichet et l'invitation à prendre rendez-vous.
 * Le conseil du jour, le Petit Moyen et le feuilleton vivent sur leurs pages (Services annexes, Le Petit Moyen).
 * Styles : css/v2/pages/hall.css.
 */
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/gabarit.php';
require_once __DIR__ . '/includes/guichets.php';

$file = file_du_guichet($bdd);
$depot = dernier_depot($bdd);
$exemple = $depot === null; // base vide : un dossier d'exemple, annoncé comme tel
$depot ??= ['id' => 1, 'statut' => 'importe', 'jour' => date('Y-m-d', strtotime('+3 weekday')), 'horaire' => HORAIRES_GUICHET[2], 'date_creation' => date('Y-m-d H:i:s')];
$statut = $depot['statut'];
$numero = numero_rendez_vous($depot);
// Le circuit d'un dossier, et jusqu'où le dernier est allé (son état réel)
$rang = ['nouveau' => 1, 'importe' => 2, 'confirme' => 3, 'annule' => 3][$statut] ?? 1;
$circuit = [
    ['Déposé', 'au guichet n° 1', 'Votre demande est reçue, numérotée, et rangée dans la corbeille du jour.'],
    ['Relevé', 'par le service du tri', 'Bertrand passe à la levée, recopie le dossier dans le registre du cabinet, et le pose sur le bon bureau.'],
    ['Tranché', 'par le conseiller moyen', 'Le rendez-vous est confirmé ou annulé. La réponse vous revient, tamponnée, dans Mon dossier.'],
    ['Archivé', 'aux archives du sous-sol', "Le jour passé, votre exemplaire disparaît de votre dossier. Le cabinet, lui, n'oublie rien."],
];
const ETAT_REGISTRE = ['nouveau' => 'Pas encore relevé', 'importe' => "À l'étude", 'confirme' => 'Confirmé', 'annule' => 'Annulé'];
$dossier = isset($_SESSION['user_id']) ? 'compte.php' : 'login.php';
$aujourdhui = new DateTimeImmutable('now', new DateTimeZone('Europe/Paris'));

page_debut([
    'titre_complet' => 'ConseilPlus+, le conseiller moyen — Le Hall',
    'description' => 'ConseilPlus+, le conseiller moyen : prenez rendez-vous au guichet, déposez votre problème, suivez votre dossier et repartez avec un verdict tamponné.',
    'page' => 'hall',
    'css' => ['css/v2/pages/hall.css'],
]);
?>
<section class="heros" data-enter aria-labelledby="heros-titre">
  <div class="conteneur grille">
    <div class="heros__texte">
      <h1 id="heros-titre">Votre problème mérite un dossier</h1>
      <p class="heros__chapeau">Prenez rendez-vous au guichet du cabinet. Votre demande est reçue, tamponnée, instruite, puis tranchée, et vous suivez chaque étape dans Mon dossier, comme un colis, en plus lent.</p>
      <div class="boutons">
        <?= bouton('Demander un conseil', 'contact.php#formulaire') ?>
        <?= bouton('Prendre rendez-vous', 'guichet.php#rendez-vous', ['variante' => 'secondaire']) ?>
      </div>
    </div>
    <div class="heros__visuel">
      <?= scene('cabinet', 'Le bureau du cabinet : quatre-vingt-quatre tiroirs, une horloge sans chiffres, une lampe allumée sur une pile de dossiers en attente.', ['prioritaire' => true, 'tailles' => '(min-width: 1024px) 46vw, 100vw']) ?>
      <div class="heros__pose"><?= ticket($file['numero'], ['guichet' => '1', 'libelle' => 'Prochain numéro',
          'date' => 'Délivré le ' . $aujourdhui->format('d/m/Y'), 'attente' => 'Personnes avant vous : ' . $file['attente']]) ?></div>
    </div>
  </div>
</section>

<?php // Signalétique du hall : trois plaques de rue, comme celles des rues de Paris (cadre vert, émail bleu, liseré blanc) ?>
<nav class="signaletique" aria-label="Où aller dans le cabinet">
  <div class="conteneur">
    <ul class="signaletique__liste">
<?php foreach ([
    ['contact.php#formulaire', '1<sup>er</sup> guichet', 'Rue du', 'Conseil', 'Écrire, réponse par email'],
    ['guichet.php#rendez-vous', '2<sup>e</sup> guichet', 'Rue du', 'Rendez-vous', 'Prendre un créneau'],
    ['services-annexes.php', 'Couloir B', 'Passage des', 'Annexes', 'Tout le reste du cabinet'],
] as [$adresse, $quartier, $voie, $nom, $action]): ?>
      <li><a class="plaque-rue" href="<?= e($adresse) ?>">
        <span class="plaque-rue__email">
          <span class="plaque-rue__quartier"><?= $quartier ?></span>
          <span class="plaque-rue__voie"><?= e($voie) ?></span>
          <span class="plaque-rue__nom"><?= e($nom) ?></span>
        </span>
        <span class="plaque-rue__action"><?= e($action) ?> <span aria-hidden="true">→</span></span>
      </a></li>
<?php endforeach; ?>
    </ul>
  </div>
</nav>

<section class="ecran ecran--papier hall-fermeture" id="ouvert" aria-labelledby="ouvert-titre">
  <div class="conteneur">
    <div class="hall-fermeture__tete">
      <div class="ecran__tete">
        <h2 id="ouvert-titre">Les horaires du guichet</h2>
        <p class="chapeau">Du lundi au vendredi, six créneaux par jour, jamais à l'heure ronde : le cabinet tient à sa réputation de sérieux. Il suffit d'un compte, d'un jour libre et d'un problème, même petit.</p>
      </div>
      <?= tampon('Ouvert', ['taille' => 'grand', 'angle' => -8, 'mention' => 'Guichet n° 1', 'decoratif' => true, 'classe' => 'hall-fermeture__tampon']) ?>
    </div>
    <div class="hall-tableau">
      <ul class="hall-tableau__horaires" aria-label="Les six horaires du guichet">
<?php foreach (HORAIRES_GUICHET as $horaire): ?>
        <li><?= e(libelle_horaire($horaire)) ?></li>
<?php endforeach; ?>
      </ul>
    </div>
    <div class="boutons hall-fermeture__action"><?= bouton('Demander un conseil', 'contact.php#formulaire') ?></div>
  </div>
</section>
<?php page_fin(); ?>
