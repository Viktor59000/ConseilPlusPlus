<?php
/**
 * contact.php — Demander un conseil : le cœur du cabinet. Une liasse à carbone (trois exemplaires) ; la demande part
 * au Bureau, un conseiller y répond, la réponse arrive par email et dans Mon dossier. Mireille garde le standard (standard.php).
 * La demande est envoyée en POST à l'API (api/contacts.php), qui la valide et l'enregistre
 * avec le statut « nouveau ». Le logiciel de gestion la récupère ensuite via l'API.
 * Client connecté : la demande lui est rattachée (id_utilisateur) pour qu'il lise la réponse dans Mon dossier (compte.php).
 */
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/gabarit.php';
require_once __DIR__ . '/includes/bdd.php';
require_once __DIR__ . '/includes/contacts.php';
require_once __DIR__ . '/includes/http.php';
require_once __DIR__ . '/includes/courriel.php';
require_once __DIR__ . '/includes/formulaire.php';
require_once __DIR__ . '/includes/textes.php';

$valeurs = ['nom' => '', 'email' => '', 'message' => '', 'type_demande' => 'Demande de conseil'];
$erreurs = [];
$erreur_api = false;
$erreur_session = false;
$trop_de_demandes = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $champ => $_) {
        $valeurs[$champ] = trim((string) ($_POST[$champ] ?? ''));
    }

    if (!csrf_valide()) {
        $erreur_session = true;
    } elseif (($_POST['site_web'] ?? '') !== '') {
        // Champ piège invisible rempli : c'est un robot. On fait semblant d'accepter sans rien enregistrer.
        header('location: contact.php?envoye=1');
        exit();
    } else {
        // L'adresse IP du visiteur est transmise à l'API pour sa limite d'envois (l'appel part du serveur)
        $reponse = appeler_api('POST', url_interne() . '/api/contacts.php', $valeurs, ['X-Client-IP: ' . $_SERVER['REMOTE_ADDR']]);
        if ($reponse['code'] === 201) {
            $id = (int) ($reponse['data']['id'] ?? 0);
            // Client connecté : la demande rejoint Mon dossier (compte.php), où il lira la réponse du cabinet
            if (isset($_SESSION['user_id']) && $id) {
                rattacher_contact(bdd(), $id, (int) $_SESSION['user_id']);
            }
            envoyer_accuse_reception(bdd(), $valeurs, $id);
            // Redirection après envoi pour éviter un double enregistrement au rechargement
            header('location: contact.php?envoye=1');
            exit();
        } elseif ($reponse['code'] === 429) {
            $trop_de_demandes = true;
        } elseif ($reponse['code'] === 422) {
            $erreurs = $reponse['data']['champs'] ?? [];
        } else {
            $erreur_api = true;
        }
    }
}

$types = ['' => 'Choisir…'] + array_combine(TYPES_DEMANDE, TYPES_DEMANDE);
$delai = ucfirst(texte_hasard('delais'));

page_debut([
    'titre' => 'Demander un conseil',
    'description' => 'Demandez un conseil à ConseilPlus+ : remplissez la liasse, un conseiller instruit votre demande et vous répond par email.',
    'page' => 'conseil',
    'css' => ['css/v2/pages/formulaire.css', 'css/v2/pages/reclamations.css'],
]);
?>
<section class="heros heros--court" data-enter aria-labelledby="heros-titre">
  <div class="conteneur">
    <h1 id="heros-titre">Demander un conseil</h1>
    <p class="heros__chapeau">Remplissez la liasse ci-dessous. Un conseiller l'instruit au cabinet et vous répond par email, signé et tamponné. Délai annoncé ce jour : <?= e(lcfirst($delai)) ?>.</p>
<?php // Le parcours de la demande, du site au Bureau puis à votre boîte mail ?>
    <ol class="parcours" aria-label="Ce qui se passe ensuite">
      <li><span class="parcours__no">1</span><strong>Vous remplissez la liasse</strong><span>Trois exemplaires : le blanc part au cabinet, le rose vous est remis.</span></li>
      <li><span class="parcours__no">2</span><strong>Un conseiller l'instruit</strong><span>Votre demande est relevée, épinglée, puis tranchée par un agent.</span></li>
      <li><span class="parcours__no">3</span><strong>La réponse arrive par email</strong><span>Signée, tamponnée « Traité », et rangée aussi dans <a class="lien" href="compte.php#demandes">Mon dossier</a>.</span></li>
    </ol>
  </div>
</section>

<section class="ecran ecran--papier" id="formulaire" aria-labelledby="titre-contact">
  <div class="conteneur grille">
    <div class="c-7 liasse">
    <form class="formulaire liasse__feuille" action="contact.php#formulaire" method="POST" novalidate aria-labelledby="titre-contact">
      <?= csrf_champ() ?>
      <!-- Champ piège : invisible pour les humains, rempli par les robots -->
      <div class="piege" aria-hidden="true">
        <label for="ct-site">Ne pas remplir</label>
        <input id="ct-site" type="text" name="site_web" tabindex="-1" autocomplete="off">
      </div>
      <div class="ecran__tete">
        <p class="liasse__entete"><span>Liasse C-1 · Demande de conseil</span><span>Exemplaire 1/3 · cabinet</span></p>
        <h2 id="titre-contact">Votre demande</h2>
        <p class="muet">Écrire en capitales d'imprimerie n'est pas obligatoire. Tous les champs le sont.<?= isset($_SESSION['user_id']) ? ' Vous êtes connecté : la réponse arrivera aussi dans Mon dossier.' : '' ?></p>
      </div>
<?php if (isset($_GET['envoye'])): ?>
      <?= bloc_alerte('L\'exemplaire blanc est parti au cabinet ; un accusé de réception vient de partir à votre adresse. Un conseiller va relever votre demande et vous répondra par email.'
          . (isset($_SESSION['user_id']) ? ' Vous suivrez aussi sa réponse dans Mon dossier.' : ''), 'succes', ['titre' => 'Exemplaire rose : votre demande est déposée']) ?>
<?php elseif ($erreur_session): ?>
      <?= bloc_alerte('Le formulaire a expiré. Merci de le renvoyer.', 'erreur', ['titre' => 'Formulaire expiré']) ?>
<?php elseif ($trop_de_demandes): ?>
      <?= bloc_alerte('Vous avez envoyé beaucoup de demandes en peu de temps. Même nous, nous avons des limites : réessayez dans une minute.', 'attention', ['titre' => 'Guichet saturé']) ?>
<?php elseif ($erreur_api): ?>
      <?= bloc_alerte('Notre guichet est momentanément fermé (service indisponible). Réessayez dans quelques instants.', 'erreur', ['titre' => 'Guichet fermé']) ?>
<?php elseif ($erreurs): ?>
      <?= bloc_alerte('Le formulaire contient ' . count($erreurs) . ' erreur(s). Corrigez les champs indiqués puis renvoyez-le.', 'erreur', ['titre' => 'Dossier incomplet']) ?>
<?php endif; ?>
      <div class="formulaire__duo">
        <?= champ('nom', 'Nom', $erreurs, ['id' => 'ct-nom', 'valeur' => $valeurs['nom'], 'requis' => true, 'maxlength' => 100, 'autocomplete' => 'name', 'officiel' => true]) ?>
        <?= champ('email', 'Adresse email', $erreurs, ['id' => 'ct-email', 'type' => 'email', 'valeur' => $valeurs['email'], 'requis' => true, 'maxlength' => 150, 'autocomplete' => 'email', 'officiel' => true]) ?>
      </div>
      <?= champ('type_demande', 'Type de demande', $erreurs, ['id' => 'ct-type', 'type' => 'select', 'options' => $types, 'valeur' => $valeurs['type_demande'], 'requis' => true]) ?>
      <?= champ('message', 'Message', $erreurs, ['id' => 'ct-message', 'type' => 'textarea', 'rows' => 6, 'valeur' => $valeurs['message'], 'requis' => true,
          'aide' => 'Une question à la fois : le cabinet n\'en tranche qu\'une par jour, de préférence la vôtre.']) ?>
      <div class="boutons liasse__pied"><?= bouton('Déposer ma demande', null, ['type' => 'submit']) ?><span class="liasse__note">Appuyez fort, il y a deux carbones.</span></div>
    </form>
    <div class="liasse__double liasse__double--rose" aria-hidden="true"><span>Exemplaire 2/3 · client</span></div>
    <div class="liasse__double liasse__double--jaune" aria-hidden="true"><span>Exemplaire 3/3 · archives</span></div>
    </div>

    <aside class="d-9 coordonnees" aria-labelledby="titre-coordonnees">
      <h3 id="titre-coordonnees" class="coordonnees__titre">Coordonnées</h3>
      <dl>
        <div><dt>Courrier</dt><dd>12 bis, impasse du Consensus Mou<br>Bâtiment C, escalier D, au fond à gauche</dd></div>
        <div><dt>Horaires</dt><dd>Du lundi au vendredi, de 14h12 à 14h47.<br>Fermé les jours de vent.</dd></div>
        <div><dt>Délai de réponse</dt><dd><?= e($delai) ?>.</dd></div>
        <div><dt>Par téléphone</dt><dd><?= lien_fleche('Joindre le standard de Mireille', 'standard.php') ?></dd></div>
      </dl>
    </aside>
  </div>
</section>
<?php page_fin(); ?>
