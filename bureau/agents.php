<?php
// bureau/agents.php — Les agents du Bureau : la liste, l'ajout d'un agent (un collègue, un compte de démonstration pour
// le correcteur…) et le retrait. Mots de passe hachés par password_hash() ; on ne peut pas se retirer soi-même.
require_once __DIR__ . '/includes/amorce.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exiger_post('agents.php');
    $action = $_POST['action'] ?? '';
    if ($action === 'creer') {
        $nom = trim((string) ($_POST['nom'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $mdp = (string) ($_POST['mdp'] ?? '');
        if ($nom === '' || mb_strlen($nom) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($mdp) < 10) {
            rediriger('agents.php', 'Nom, adresse email valide et mot de passe de 10 caractères au moins.', 'erreur');
        }
        $existe = $bdd->prepare('SELECT COUNT(*) FROM agents WHERE email = ?');
        $existe->execute([$email]);
        if ($existe->fetchColumn()) {
            rediriger('agents.php', 'Un agent utilise déjà cette adresse.', 'erreur');
        }
        $bdd->prepare('INSERT INTO agents (nom, email, mdp) VALUES (?, ?, ?)')->execute([$nom, $email, password_hash($mdp, PASSWORD_DEFAULT)]);
        rediriger('agents.php', 'Agent ajouté. Transmettez-lui son mot de passe en main propre, pas par le dépôt.');
    }
    if ($action === 'retirer') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $agent['id']) {
            rediriger('agents.php', 'On ne se retire pas soi-même : demandez à un collègue.', 'erreur');
        }
        // Ses dossiers et ses notes restent ; leur responsable devient « personne » (ON DELETE SET NULL)
        $bdd->prepare('DELETE FROM agents WHERE id = ?')->execute([$id]);
        rediriger('agents.php', 'Agent retiré. Ses dossiers restent, sans responsable.');
    }
    rediriger('agents.php');
}

$agents = $bdd->query('SELECT id, nom, email, date_creation FROM agents ORDER BY nom')->fetchAll();

$titre = 'Agents';
$page = 'agents';
require __DIR__ . '/includes/haut.php';
?>
<header class="tete">
  <div class="tete__texte">
    <h1>Agents</h1>
    <p class="tete__sous">Les personnes qui ont accès au Bureau. Chacune a son compte : ses prises en charge, ses notes et ses réponses portent son nom.</p>
  </div>
</header>

<div class="zone">
  <div class="grille-b">
    <section class="panneau s-8" aria-labelledby="titre-agents">
      <div class="panneau__tete"><h2 id="titre-agents">Agents en poste</h2><span class="note-b"><?= nombre_de(count($agents), 'agent') ?></span></div>
      <div class="defile">
        <table class="table-b">
          <thead><tr><th scope="col">Nom</th><th scope="col">Adresse email</th><th scope="col">Depuis le</th><th scope="col"><span class="visuellement-cache">Action</span></th></tr></thead>
          <tbody>
<?php foreach ($agents as $a): ?>
            <tr>
              <td><?= e($a['nom']) ?><?= (int) $a['id'] === (int) $agent['id'] ? ' <span class="note-b">(vous)</span>' : '' ?></td>
              <td class="mono"><?= e($a['email']) ?></td>
              <td class="mono muet"><?= date_courte($a['date_creation']) ?></td>
              <td>
<?php if ((int) $a['id'] !== (int) $agent['id']): ?>
                <form class="actions-ligne" method="post">
                  <?= csrf_champ() ?>
                  <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                  <button class="mini mini--danger" type="submit" name="action" value="retirer">Retirer</button>
                </form>
<?php endif; ?>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="panneau s-4" aria-labelledby="titre-nouvel-agent">
      <div class="panneau__tete"><h2 id="titre-nouvel-agent">Ajouter un agent</h2></div>
      <div class="panneau__corps">
        <form class="formulaire-b" method="post">
          <?= csrf_champ() ?>
          <div class="champ-b"><label for="ag-nom">Nom affiché</label>
            <input class="saisie" id="ag-nom" name="nom" required maxlength="100" autocomplete="off"></div>
          <div class="champ-b"><label for="ag-email">Adresse email (identifiant)</label>
            <input class="saisie" id="ag-email" name="email" type="email" required maxlength="191" autocomplete="off"></div>
          <div class="champ-b"><label for="ag-mdp">Mot de passe (10 caractères au moins)</label>
            <input class="saisie" id="ag-mdp" name="mdp" type="password" required minlength="10" autocomplete="new-password"></div>
          <div><?= bouton('Ajouter l\'agent', null, ['nom' => 'action', 'valeur' => 'creer', 'fleche' => false]) ?></div>
        </form>
      </div>
    </section>
  </div>
</div>
<?php require __DIR__ . '/includes/bas.php'; ?>
