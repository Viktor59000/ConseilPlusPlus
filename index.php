<?php
/**
 * index.php — Le Hall (accueil du Guichet) : la démonstration en trois temps.
 * 1. Le héros : prendre un numéro (le ticket lit la vraie file des rendez-vous).
 * 2. Des deux côtés du guichet : le dernier dossier déposé, vu par le client (site) et par Le Bureau (logiciel de
 *    gestion), avec entre les deux les requêtes de l'API qui l'ont fait passer de l'un à l'autre, cochées selon son
 *    statut réel. Rien de personnel n'est affiché (ni nom, ni email, ni téléphone).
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
// Les requêtes qui font traverser le dossier, et jusqu'où il est allé (statut réel côté site)
$rang = ['nouveau' => 1, 'importe' => 2, 'confirme' => 3, 'annule' => 3][$statut] ?? 1;
$requetes = [
    ['POST', '/api/inscriptions.php', '201 Created', 'Le client dépose sa demande. Le site la range, statut « nouveau ».'],
    ['GET', '/api/inscriptions.php?depuis_id=' . max(0, (int) $depot['id'] - 1), '200 OK', 'Le Bureau relève les demandes plus récentes que la dernière reçue, et les copie dans sa table inscris.'],
    ['PATCH', '/api/inscriptions.php?id=' . (int) $depot['id'], '200 OK', 'Le Bureau tranche (confirmé ou annulé) et renvoie sa réponse au site.'],
    ['DELETE', '/api/inscriptions.php', '200 OK', 'Une fois le jour passé, le site oublie le rendez-vous : seul Le Bureau en garde la trace.'],
];
const STATUT_COTE_BUREAU = ['nouveau' => 'Pas encore relevé', 'importe' => 'À traiter', 'confirme' => 'Confirmé', 'annule' => 'Annulé'];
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
        <?= bouton('Prendre rendez-vous', 'guichet.php#rendez-vous') ?>
        <?= bouton('Suivre mon dossier', $dossier, ['variante' => 'secondaire']) ?>
      </div>
    </div>
    <div class="heros__visuel">
      <?= scene('cabinet', 'Le bureau du cabinet : quatre-vingt-quatre tiroirs, une horloge sans chiffres, une lampe allumée sur une pile de dossiers en attente.', ['prioritaire' => true, 'tailles' => '(min-width: 1024px) 46vw, 100vw']) ?>
      <div class="heros__pose"><?= ticket($file['numero'], ['guichet' => '1', 'libelle' => 'Prochain numéro',
          'date' => 'Délivré le ' . $aujourdhui->format('d/m/Y'), 'attente' => 'Personnes avant vous : ' . $file['attente']]) ?></div>
    </div>
  </div>
</section>

<section class="ecran ecran--fond-2 cotes" id="deux-cotes" aria-labelledby="cotes-titre">
  <div class="conteneur">
    <div class="ecran__tete">
      <h2 id="cotes-titre">Le même dossier, des deux côtés du guichet</h2>
      <p class="chapeau">À gauche, ce que lit le client. À droite, ce que voit Le Bureau, le logiciel de gestion du cabinet. Entre les deux, l'API, qui transporte le dossier sans jamais l'ouvrir.</p>
    </div>
    <p class="cotes__source"><?= $exemple ? "Dossier d'exemple : aucun rendez-vous n'a encore été déposé." : 'Le dernier dossier déposé, en direct. Sans nom ni téléphone : le cabinet est absurde, pas indiscret.' ?></p>
    <div class="cotes__grille">
      <article class="cotes__feuille cotes__feuille--client" aria-labelledby="cotes-client">
        <p class="cotes__lieu">Côté client · Mon dossier</p>
        <h3 id="cotes-client" class="cotes__numero"><?= e($numero) ?></h3>
        <dl class="cotes__champs">
          <div><dt>Rendez-vous</dt><dd><?= e(libelle_jour_court($depot['jour'])) ?>,<br><span class="mono"><?= e(libelle_horaire($depot['horaire'])) ?></span></dd></div>
          <div><dt>Déposé le</dt><dd class="mono"><?= e(date('d/m/Y', strtotime($depot['date_creation']))) ?></dd></div>
          <div><dt>État</dt><dd><?= e(LIBELLES_INSCRIPTION[$statut] ?? $statut) ?></dd></div>
        </dl>
<?php if ($statut === 'confirme' || $statut === 'annule'): ?>
        <?= tampon($statut === 'confirme' ? 'Confirmé' : 'Annulé', ['couleur' => $statut === 'confirme' ? 'vert' : 'rouge', 'taille' => 'petit', 'angle' => -7, 'decoratif' => true, 'classe' => 'cotes__tampon']) ?>
<?php endif; ?>
      </article>

      <ol class="cotes__fil" aria-label="Les requêtes de l'API qui font traverser le dossier">
<?php foreach ($requetes as $i => [$methode, $chemin, $reponse, $phrase]): $faite = $i < $rang; ?>
        <li class="cotes__requete<?= $faite ? ' cotes__requete--faite' : '' ?>">
          <p class="cotes__ligne"><span class="cotes__methode"><?= $methode ?></span> <code><?= e($chemin) ?></code></p>
          <p class="cotes__reponse"><?= $faite ? e($reponse) : 'pas encore' ?></p>
          <p class="cotes__phrase"><?= e($phrase) ?></p>
        </li>
<?php endforeach; ?>
      </ol>

      <article class="cotes__feuille cotes__feuille--bureau<?= $statut === 'nouveau' ? ' cotes__feuille--attente' : '' ?>" aria-labelledby="cotes-bureau">
        <p class="cotes__lieu">Côté Bureau · table inscris</p>
        <h3 id="cotes-bureau" class="cotes__numero">remote_Id <?= (int) $depot['id'] ?></h3>
        <dl class="cotes__champs mono">
          <div><dt>jour</dt><dd><?= e($depot['jour']) ?></dd></div>
          <div><dt>horaire</dt><dd><?= e($depot['horaire']) ?></dd></div>
          <div><dt>Statut</dt><dd><?= e(STATUT_COTE_BUREAU[$statut] ?? $statut) ?></dd></div>
        </dl>
      </article>
    </div>
    <p class="cotes__suite"><?= lien_fleche("Lire la documentation de l'API", 'developpeurs.php') ?></p>
  </div>
</section>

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
    <div class="boutons hall-fermeture__action"><?= bouton('Prendre rendez-vous', 'guichet.php#rendez-vous') ?></div>
  </div>
</section>
<?php page_fin(); ?>
