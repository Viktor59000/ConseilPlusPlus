<?php
// bureau/tableau.php — Page d'arrivée du Bureau (le « tableau » de la séance) : quatre files d'attente (à synchroniser,
// rendez-vous du jour, à traiter, en retard), les listes de travail (prochains rendez-vous, mes dossiers, retards), puis
// la vue d'ensemble (débit du guichet sur 14 jours, statuts) ; au second plan : types de demandes, palmarès du Petit
// Moyen, sauvegardes, purge.
require_once __DIR__ . '/includes/amorce.php';

$compte = $bdd->query("SELECT statut, COUNT(*) AS n FROM dossiers GROUP BY statut")->fetchAll(PDO::FETCH_KEY_PAIR);
$compte_rdv = $bdd->query("SELECT statut, COUNT(*) AS n FROM inscris WHERE jour >= CURDATE() GROUP BY statut")->fetchAll(PDO::FETCH_KEY_PAIR);
$par_type = $bdd->query("SELECT type_demande, COUNT(*) AS n FROM dossiers GROUP BY type_demande ORDER BY n DESC")->fetchAll();
$mes_dossiers = filtrer_dossiers($bdd, criteres_dossiers(['vue' => 'moi', 'tri' => 'echeance']), $agent['id'], 50);
$mes_dossiers = array_slice(array_filter($mes_dossiers, fn ($d) => $d['statut'] !== 'classe'), 0, 6);
$en_retard = filtrer_dossiers($bdd, criteres_dossiers(['vue' => 'retard', 'tri' => 'echeance']), $agent['id'], 6);
$nb_retard = (int) $bdd->query('SELECT COUNT(*) FROM dossiers d WHERE ' . SQL_EN_RETARD)->fetchColumn();
$purgeables = (int) $bdd->query('SELECT COUNT(*) FROM dossiers WHERE ' . SQL_PURGEABLES)->fetchColumn();
$dernier = $bdd->query("SELECT * FROM releves WHERE nature = 'releve' ORDER BY date_releve DESC LIMIT 1")->fetch();
// Palmarès des votes du public, lu par l'API publique du site (le Bureau ne touche pas à sa base)
$palmares = api('GET', 'votes.php?palmares=5', null, false);
$palmares = $palmares['code'] === 200 && is_array($palmares['data']) ? $palmares['data'] : null;
$total = array_sum($compte);
// Inscriptions aux rendez-vous : en attente sur le site (total lu par l'API), à traiter et rendez-vous du jour (base du Bureau)
$attente = api('GET', 'inscriptions.php?statut=nouveau&page=1&par_page=1', null, true, 5);
$a_synchroniser = $attente['code'] === 200 ? (int) ($attente['data']['total'] ?? 0) : null;
$inscris_a_traiter = (int) ($compte_rdv['a_traiter'] ?? 0);
$rdv_du_jour = filtrer_inscris($bdd, criteres_inscris(['jour' => date('Y-m-d')]), 50);
$rdv_du_jour = array_values(array_filter($rdv_du_jour, fn ($i) => $i['statut'] !== 'annule'));
$prochains = $bdd->query("SELECT * FROM inscris WHERE statut <> 'annule' AND (jour > CURDATE() OR (jour = CURDATE() AND horaire >= CURTIME()))
                          ORDER BY jour, horaire, id LIMIT 7")->fetchAll();
$debit = debit_guichet($bdd, 14);
$dossiers_a_traiter = (int) ($compte['a_traiter'] ?? 0);
// Le tableau de liège : les demandes qui attendent une réponse, les plus anciennes d'abord (épinglées par le relevé)
$epingles = $bdd->query("SELECT id, id_site, nom, type_demande, message, date_demande FROM dossiers
                         WHERE statut = 'a_traiter' ORDER BY date_demande, id LIMIT 8")->fetchAll();

$titre = 'Tableau';
$page = 'tableau';
require __DIR__ . '/includes/haut.php';
?>
<header class="tete">
  <div class="tete__texte">
    <p class="tete__ref"><span><?= e(ucfirst(jour_long(date('Y-m-d')))) ?></span></p>
    <h1>Bonjour, <?= e($agent['nom']) ?>.</h1>
    <p class="tete__sous"><?= $dernier
        ? 'Dernier relevé du courrier le ' . date_courte($dernier['date_releve']) . ' : ' . e(lcfirst($dernier['detail']))
        : 'Le courrier n\'a jamais été relevé. Il s\'accumule, sereinement.' ?></p>
  </div>
  <div class="tete__actions">
    <form method="post" action="releve.php">
      <?= csrf_champ() ?>
      <?= bouton('Relever le courrier', null, ['variante' => 'secondaire', 'fleche' => false, 'icone_html' => picto_bureau('courrier')]) ?>
    </form>
    <form method="post" action="synchro.php">
      <?= csrf_champ() ?>
      <?= bouton('Lancer la synchro', null, ['fleche' => false, 'icone_html' => picto_bureau('synchro')]) ?>
    </form>
  </div>
</header>

<div class="zone">
  <section class="liege" aria-labelledby="titre-liege">
    <div class="liege__tete">
      <h2 id="titre-liege">Sur le tableau de liège</h2>
      <p><?= $dossiers_a_traiter
          ? e(ucfirst(nombre_de($dossiers_a_traiter, 'demande attend', 'demandes attendent'))) . ' une réponse. Prenez la plus ancienne, à gauche.'
          : 'Rien d\'épinglé. Relevez le courrier : de nouvelles demandes attendent peut-être sur le site.' ?></p>
    </div>
<?php if ($epingles): ?>
    <ul class="liege__fiches">
<?php foreach ($epingles as $k => $d): ?>
      <li class="fiche-l" style="--penche: <?= [-2, 1.5, -1, 2.2, -1.6, .8, -2.4, 1.2][$k % 8] ?>deg">
        <span class="fiche-l__punaise" aria-hidden="true"></span>
        <p class="fiche-l__ref"><span><?= numero_dossier($d['id_site']) ?></span><span><?= date_courte($d['date_demande']) ?></span></p>
        <p class="fiche-l__nom"><?= e($d['nom']) ?></p>
        <p class="fiche-l__type"><?= e($d['type_demande']) ?></p>
        <p class="fiche-l__message"><?= e(mb_strimwidth($d['message'], 0, 140, '…')) ?></p>
        <a class="fiche-l__action" href="dossier.php?id=<?= (int) $d['id'] ?>#reponse-officielle">Répondre<span class="visuellement-cache"> à <?= e($d['nom']) ?></span> <span aria-hidden="true">→</span></a>
      </li>
<?php endforeach; ?>
    </ul>
<?php if ($dossiers_a_traiter > count($epingles)): ?>
    <p class="liege__suite"><a class="lien-b" href="salle-de-tri.php">Et <?= $dossiers_a_traiter - count($epingles) ?> autres dans la Salle de tri</a></p>
<?php endif; ?>
<?php else: ?>
    <form method="post" action="releve.php" class="liege__vide">
      <?= csrf_champ() ?>
      <?= bouton('Relever le courrier', null, ['fleche' => false, 'icone_html' => picto_bureau('courrier')]) ?>
    </form>
<?php endif; ?>
  </section>

  <section class="tuiles" aria-label="Files d'attente">
    <a class="tuile<?= $a_synchroniser ? ' tuile--accent' : '' ?>" href="synchro.php">
      <span class="tuile__libelle">À synchroniser</span>
      <span class="tuile__valeur"><?= $a_synchroniser ?? '—' ?></span>
      <span class="tuile__detail"><?= $a_synchroniser === null ? e(message_erreur_api($attente)) : ($a_synchroniser ? 'inscriptions attendent sur le site' : 'rien n\'attend sur le site') ?></span>
    </a>
    <a class="tuile" href="planning.php">
      <span class="tuile__libelle">Rendez-vous du jour</span>
      <span class="tuile__valeur"><?= count($rdv_du_jour) ?></span>
      <span class="tuile__detail"><?= $rdv_du_jour ? 'le premier à ' . horaire_court($rdv_du_jour[0]['horaire']) : 'le guichet reste ouvert, par principe' ?></span>
    </a>
    <a class="tuile<?= $dossiers_a_traiter + $inscris_a_traiter ? ' tuile--accent' : '' ?>" href="salle-de-tri.php">
      <span class="tuile__libelle">À traiter</span>
      <span class="tuile__valeur"><?= $dossiers_a_traiter + $inscris_a_traiter ?></span>
      <span class="tuile__detail"><?= $dossiers_a_traiter ?> réclamation<?= $dossiers_a_traiter > 1 ? 's' : '' ?> et <?= $inscris_a_traiter ?> rendez-vous</span>
    </a>
    <a class="tuile<?= $nb_retard ? ' tuile--alerte' : '' ?>" href="dossiers.php?vue=retard&amp;tri=echeance">
      <span class="tuile__libelle">En retard</span>
      <span class="tuile__valeur"><?= $nb_retard ?></span>
      <span class="tuile__detail"><?= $nb_retard ? 'échéance interne dépassée' : 'le Bureau est, pour une fois, dans les temps' ?></span>
    </a>
  </section>

  <div class="grille-b grille-b--etiree">
    <section class="panneau s-6" aria-labelledby="titre-prochains">
      <div class="panneau__tete">
        <h2 id="titre-prochains">Prochains rendez-vous</h2>
        <a class="lien-b" href="planning.php">Ouvrir le planning</a>
      </div>
<?php if (!$prochains): ?>
      <p class="vide">Aucun rendez-vous à venir. Lancez une synchro : ils attendent peut-être sur le site.</p>
<?php else: ?>
      <ul class="lignes">
<?php foreach ($prochains as $i): ?>
        <li><span class="mono"><?= $i['jour'] === date('Y-m-d') ? 'Auj.' : date('d/m', strtotime($i['jour'])) ?> <?= horaire_court($i['horaire']) ?></span>
          <a class="reste" href="inscrits.php?id=<?= (int) $i['id'] ?>"><?= e($i['prenom'] . ' ' . $i['nom']) ?></a>
          <span class="pousse"><?= pastille($i['statut'], STATUTS_INSCRIS[$i['statut']]) ?></span></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </section>

    <section class="panneau s-6" aria-labelledby="titre-mes-dossiers">
      <div class="panneau__tete">
        <h2 id="titre-mes-dossiers">Mes dossiers</h2>
        <a class="lien-b" href="dossiers.php?vue=moi&amp;tri=echeance">Tous mes dossiers</a>
      </div>
<?php if (!$mes_dossiers): ?>
      <p class="vide">Aucun dossier ouvert ne vous est affecté. Prenez-en un dans la <a href="salle-de-tri.php">Salle de tri</a>.</p>
<?php else: ?>
      <ul class="lignes">
<?php foreach ($mes_dossiers as $d): ?>
        <li><a class="mono" href="dossier.php?id=<?= $d['id'] ?>"><?= numero_dossier($d['id_site']) ?></a>
          <span class="reste"><?= e($d['nom']) ?></span>
          <span class="pousse"><?= en_retard($d) ? pastille('retard', 'Échéance ' . date_echeance($d['echeance'])) : '<span class="note-b">' . ($d['echeance'] ? 'Échéance ' . date_echeance($d['echeance']) : 'Sans échéance') . '</span>' ?></span></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
<?php if ($en_retard): ?>
      <div class="panneau__tete panneau__tete--suite"><h3>En retard, tous agents confondus</h3><a class="lien-b" href="dossiers.php?vue=retard&amp;tri=echeance">Voir les retards</a></div>
      <ul class="lignes">
<?php foreach ($en_retard as $d): ?>
        <li><a class="mono" href="dossier.php?id=<?= $d['id'] ?>"><?= numero_dossier($d['id_site']) ?></a>
          <span class="reste"><?= e($d['nom']) ?></span>
          <span class="pousse"><?= pastille('retard', date_echeance($d['echeance'])) ?></span></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </section>

    <section class="panneau s-7" aria-labelledby="titre-debit">
      <div class="panneau__tete">
        <h2 id="titre-debit">Débit du guichet</h2>
        <span class="note-b">Demandes et rendez-vous déposés sur le site</span>
      </div>
      <div class="panneau__corps">
        <?= graphique_barres($debit, ['titre' => '14 derniers jours', 'sous_titre' => 'du ' . date('d/m', strtotime('-13 day')) . ' au ' . date('d/m') . ', aujourd\'hui en surbrillance',
            'unite' => 'dépôts', 'entete' => 'Jour du mois', 'accent' => 13, 'hauteur' => 168]) ?>
      </div>
    </section>

    <section class="panneau s-5" aria-labelledby="titre-statuts">
      <div class="panneau__tete">
        <h2 id="titre-statuts">Où en sont les dossiers</h2>
        <a class="lien-b" href="salle-de-tri.php">Salle de tri</a>
      </div>
      <div class="panneau__corps">
        <?= repartition('Réclamations', [
            [STATUTS_BUREAU['a_traiter'], (int) ($compte['a_traiter'] ?? 0)],
            [STATUTS_BUREAU['en_cours'], (int) ($compte['en_cours'] ?? 0)],
            [STATUTS_BUREAU['classe'], (int) ($compte['classe'] ?? 0)],
        ], 'dossier', 'dossiers', 'rep-dossiers') ?>
        <?= repartition('Rendez-vous à venir', [
            [STATUTS_INSCRIS['a_traiter'], (int) ($compte_rdv['a_traiter'] ?? 0)],
            [STATUTS_INSCRIS['confirme'], (int) ($compte_rdv['confirme'] ?? 0)],
            [STATUTS_INSCRIS['annule'], (int) ($compte_rdv['annule'] ?? 0)],
        ], 'rendez-vous', 'rendez-vous', 'rep-rdv') ?>
        <p class="note-b">Taux de classement : <?= $total ? round(100 * ($compte['classe'] ?? 0) / $total) : 0 ?> %. Objectif : moyen.</p>
      </div>
    </section>
  </div>

  <section class="second-plan" aria-labelledby="titre-reste">
    <h2 id="titre-reste" class="second-plan__titre">Le reste du Bureau</h2>
    <div class="grille-b">
      <section class="panneau s-4" aria-labelledby="titre-types">
        <div class="panneau__tete"><h3 id="titre-types">Demandes par type</h3></div>
        <div class="panneau__corps">
<?php if (!$par_type): ?>
          <p class="note-b">Pas encore de dossier. La répartition est donc parfaitement équilibrée.</p>
<?php else: ?>
          <?= barres($par_type, 'type_demande', 'n', $total) ?>
<?php endif; ?>
        </div>
      </section>

      <section class="panneau s-4" aria-labelledby="titre-palmares">
        <div class="panneau__tete"><h3 id="titre-palmares">Palmarès du Petit Moyen</h3><a class="lien-b" href="petit-moyen.php">Relire le mot de demain</a></div>
<?php if ($palmares === null): ?>
        <p class="vide">Palmarès indisponible : le site ne répond pas.</p>
<?php elseif (!$palmares): ?>
        <p class="vide">Aucun vote pour l'instant. Le public réfléchit.</p>
<?php else: ?>
        <ol class="lignes">
<?php foreach ($palmares as $rang => $p): ?>
          <li><span class="mono"><?= $rang + 1 ?></span><strong class="reste"><?= e($p['mot']) ?></strong>
            <span class="pousse note-b"><?= (int) $p['moyen'] ?> moyen, <?= (int) $p['pas_moyen'] ?> pas moyen</span></li>
<?php endforeach; ?>
        </ol>
<?php endif; ?>
      </section>

      <section class="panneau s-4" aria-labelledby="titre-sauvegarde">
        <div class="panneau__tete"><h3 id="titre-sauvegarde">Sauvegardes</h3></div>
        <div class="panneau__corps">
          <p class="note-b">Fichiers .sql complets, à garder en lieu sûr : ils contiennent les adresses email et les mots de passe chiffrés. Pour les réimporter : phpMyAdmin, base vide, Importer.</p>
          <div class="boutons">
            <form method="post" action="export.php"><?= csrf_champ() ?><button class="mini" name="base" value="site" type="submit">Base du site</button></form>
            <form method="post" action="export.php"><?= csrf_champ() ?><button class="mini" name="base" value="gestion" type="submit">Base du Bureau</button></form>
          </div>
        </div>
      </section>

      <section class="panneau s-12" aria-labelledby="titre-purge">
        <div class="panneau__tete"><h3 id="titre-purge">Purge des anciens dossiers</h3></div>
        <div class="panneau__corps">
          <p class="note-b"><?= $purgeables
              ? e(ucfirst(nombre_de($purgeables, 'dossier classé', 'dossiers classés'))) . ' depuis plus de 6 mois, encore sur le site. La purge les supprime de la base du site (<code>DELETE /api/contacts.php</code>, 200 au plus par passage) ; les dossiers restent au Bureau.'
              : 'Aucun dossier classé depuis plus de 6 mois n\'est encore sur le site : rien à purger.' ?></p>
<?php if ($purgeables): ?>
          <form method="post" action="purge.php" class="filtres-b">
            <?= csrf_champ() ?>
            <input type="hidden" name="lot" value="1">
            <label class="confirmer-b"><input type="checkbox" name="confirmer" value="1" required> Je confirme la suppression sur le site</label>
            <button class="mini mini--danger" type="submit">Purger <?= nombre_de($purgeables, 'demande') ?></button>
          </form>
<?php endif; ?>
        </div>
      </section>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/bas.php'; ?>
