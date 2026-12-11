# Le Bureau — logiciel de gestion

Deuxième application du projet (attendu du cours) : le back-office du cabinet. Elle **ne lit jamais la base du site** :
les demandes de contact et les inscriptions aux rendez-vous arrivent uniquement par l'API REST (`api/contacts.php`,
`api/inscriptions.php`, clé `X-API-Key`).

- En local : http://localhost/Site/bureau/
- En ligne : https://conseilplus-bureau-k8w7.onrender.com (service Render distinct ; l’ancienne adresse /bureau/ du site y redirige)

## Fonctionnement

1. **Relever le courrier** (tableau de bord) :
   `GET /api/contacts.php?statut=nouveau` → chaque demande devient un dossier dans la base `gestion`,
   puis `PATCH /api/contacts.php?id=…` la marque `importe` sur le site.
   Sans doublon possible : `id_site` est unique, et une demande dont le marquage a échoué est re-marquée au relevé suivant.
2. **Dossiers** : liste filtrable (statut, type, « assignés à moi », « en retard »), recherche dans le nom, l'email
   **et le message**, tri par date de réception ou par échéance. **Exporter en CSV** télécharge la sélection affichée
   (`bureau/export-dossiers.php`, POST + CSRF ; BOM UTF-8, séparateur `;`, lisible directement par Excel ; une cellule
   commençant par `=`, `+`, `-` ou `@` est préfixée d'une apostrophe pour ne jamais être lue comme une formule).
3. **Fiche dossier** : prise en charge, réponse officielle proposée par le cabinet (conseil tiré de `GET /api/conseils.php`),
   modifiable, puis « Envoyer par email et classer » (voir ci-dessous ; sans configuration, la réponse est archivée).
   - **Affectation** : un agent responsable (liste des agents) et une **échéance** interne (vraie date), à ne pas confondre
     avec le « délai estimé » absurde annoncé au client. « Prendre en charge » fait de l'agent le responsable s'il n'y en a pas.
   - **Dernier intervenant** : mis à jour par les actions qui modifient le dossier (prise en charge, affectation,
     enregistrement, classement, réouverture), pas par « Rédiger une réponse », qui ne fait que proposer un texte.
   - **Notes internes** : visibles des seuls agents, jamais envoyées au demandeur ni exportées.
   - **Autres demandes de cette personne** : les autres dossiers ouverts à la même adresse email.
   - **Purger du site** (dossier classé) : `DELETE /api/contacts.php?id=…` supprime la demande dans la base du site ;
     le dossier reste au Bureau avec sa date de purge. Case de confirmation obligatoire (`bureau/purge.php`).
   - **Boucle retour** : au classement (email envoyé ou réponse archivée), le Bureau dépose aussi la réponse sur le site
     (`PATCH /api/contacts.php?id=…` avec `{ "statut": "repondu", "reponse": … }`) : le client qui était connecté en
     écrivant la lit dans « Mon dossier ». Si le site ne répond pas, le dossier est quand même classé et l'annonce le dit :
     le bouton « Redéposer sur le site » refait seulement ce dépôt, sans renvoyer d'email. Demande déjà supprimée
     sur le site (par le client ou par une purge) : `404`, signalé sans erreur.
4. **Tableau de bord** : chiffres (dont le nombre de dossiers en retard), « Mes dossiers », « En retard » (échéance
   dépassée, dossier non classé), dossiers en attente, et **purge en lot** des dossiers classés depuis plus de 6 mois
   (200 au plus par passage, avec confirmation).
5. **Journal** (`journal.php`) : chaque relevé (nombre de dossiers créés, erreurs) et chaque purge du site.
6. **Petit Moyen** (`petit-moyen.php`) : modération du mot de demain avant sa publication à minuit, uniquement par l'API.
   Relecture (`GET /api/mot-du-jour.php?date=<demain>`, clé requise), correction des textes (`PATCH`, erreurs `422`
   affichées champ par champ), rejet avec confirmation (`DELETE` : le jour venu, la banque choisira), ou préparation
   d'un sketch par l'IA quand rien n'est prêt (`POST`, attente jusqu'à 90 s). Les jours déjà publiés ne se modifient pas.

Statuts d'un dossier : `a_traiter` → `en_cours` → `classe` (réouverture possible).

## Inscriptions aux rendez-vous

Exigence du tableau de la séance : le site vitrine recueille des inscriptions à un rendez-vous au guichet (client
connecté : nom, prénom, email, téléphone, jour, horaire) ; la Gestion les synchronise dans sa table `inscris`.
Onglets en tête de la navigation : **Planning, Inscrits, Synchro, Export, Déconnexion** ; les services existants
(tableau de bord, dossiers, Petit Moyen, journal, statistiques, clés) suivent sur une seconde ligne.
Page d'arrivée (`tableau.php`) : bloc « Inscriptions au guichet » (à synchroniser, à traiter, rendez-vous du jour).

1. **Synchro** (`synchro.php`, bouton) : `GET /api/inscriptions.php?statut=nouveau` → insertion sans doublon
   (`remote_id` unique, `INSERT IGNORE`) → `PATCH /api/inscriptions.php?id=…` `{ "statut": "importe" }`. Puis
   `GET …?statut=annule&du=<aujourd'hui>` : les rendez-vous annulés par les clients passent `annule`. Compte rendu
   (importées, déjà présentes, annulations reportées, erreurs) et trace au journal (`releves`, nature `synchro`).
   Un marquage échoué laisse l'inscription « nouveau » sur le site : la synchro suivante la re-marque sans la recréer.
2. **Planning** (`planning.php`) : vue semaine (jours en colonnes, créneaux en lignes ; horaires du guichet lus par
   l'API publique des créneaux), semaine précédente / suivante, puis la même semaine en liste (lecture linéaire).
3. **Inscrits** (`inscrits.php`) : tableau filtrable (statut, jour, recherche nom / prénom / email / téléphone),
   boutons Confirmer / Annuler (réponse type), fiche `?id=` avec le problème déposé (lu par l'API, non copié) et une
   réponse modifiable. La décision part au site (`PATCH` statut + `reponse`, 500 caractères) ; le statut local ne
   change que si le site l'a reçue (ou si l'inscription n'y existe plus : `404`).
4. **Export** (`export-inscrits.php`) : CSV des inscrits (mêmes filtres ; BOM UTF-8, séparateur `;`, en-têtes = colonnes
   du tableau). **Déconnexion** : la déconnexion existante (POST + CSRF), retour à la connexion.

Statuts : Gestion `a_traiter` → `confirme` ou `annule` ; côté site `nouveau` → `importe` → `confirme` ou `annule`
(correspondance : `a_traiter` = `importe`).

Table `inscris` (colonnes du tableau, en minuscules sans accent) :

| Tableau | Colonne | Type |
|---|---|---|
| Id | `id` | INT, clé primaire |
| remote_Id | `remote_id` | INT, unique (id de l'inscription sur le site) |
| Nom, prénom, email, Téléphone | `nom`, `prenom`, `email`, `telephone` | VARCHAR |
| jour, horaire | `jour`, `horaire` | DATE, TIME |
| create_at | `create_at` | DATETIME (dépôt sur le site) |
| Statut | `statut` | ENUM `a_traiter`, `confirme`, `annule` |

## Envoi des réponses par email (Brevo)

Render bloque le SMTP (ports 25, 465, 587) sur l'offre gratuite depuis septembre 2025 : les réponses partent donc par
l'**API HTTPS de Brevo** (gratuit, 300 emails par jour, sans carte bancaire).

1. Créer un compte sur brevo.com.
2. *Senders, domains & dedicated IPs* → *Senders* → ajouter l'adresse d'expédition et la confirmer (lien reçu par email).
3. *SMTP & API* → *API keys* → générer une clé.
4. Dans Render → conseilplus → Environment : `BREVO_API_KEY` (la clé) et `BUREAU_EXPEDITEUR` (l'adresse confirmée).
   En local : les mêmes valeurs dans `bureau/config.php`.

Sans ces réglages, « Archiver et classer » garde la réponse dans le dossier sans envoyer de mail. Si l'envoi échoue
(adresse invalide, quota atteint), le dossier reste ouvert avec la réponse enregistrée, pour réessayer.
Colonne `envoi` du dossier : `envoye`, `archive` ou `echec`.

## Statistiques et tons de réponse

- **Statistiques** (`bureau/statistiques.php`) : appels à l'API par jour (7, 14 ou 30 jours), ressources, codes de réponse,
  applications appelantes. Lu par l'API elle-même (`GET /api/statistiques.php`, clé requise).
- **Clés d'API** (`bureau/cles.php`) : délivrer une clé à une autre application (droits lecture et/ou écriture, affichée une
  seule fois), la révoquer, puis l'effacer. Passe par `/api/cles.php`, réservé à la clé maîtresse du Bureau.
- **Ton de la réponse** proposée dans un dossier : standard, très administratif (articles, références) ou chaleureux (moyennement).

## Sauvegardes

Tableau de bord → carte « Sauvegardes » : un clic télécharge un fichier `.sql` complet.
- **Base du site** : demandée à l'API (`api/export.php`, clé requise) — le Bureau ne lit toujours pas la base du site.
- **Base du Bureau** : exportée directement (`bureau/export.php`).
Réimport : phpMyAdmin → base vide → *Importer*. Testé : réimport sans erreur, données identiques.

## Base `gestion` (créée automatiquement)

| Table | Rôle |
|---|---|
| `agents` | Comptes du Bureau (mot de passe `password_hash`) |
| `dossiers` | Demandes importées (`id_site` = id de la demande sur le site), statut, réponse, `id_agent` (dernier intervenant), `id_responsable`, `echeance`, `date_purge` |
| `notes` | Notes internes des dossiers (`id_dossier`, `id_agent`, `texte`, `date`) |
| `releves` | Journal du Bureau : relevés de courrier, synchros des inscriptions et purges (colonne `nature` : `releve`, `synchro` ou `purge`) |
| `inscris` | Inscriptions aux rendez-vous synchronisées depuis le site (voir « Inscriptions aux rendez-vous ») |

Les colonnes et tables ajoutées après coup sont créées par des migrations idempotentes (`bureau/includes/bdd.php`).
Pas de clé étrangère sur les nouvelles colonnes : la base locale (WAMP) crée des tables MyISAM.

## Installation

- **En local** : copier `bureau/config.example.php` en `bureau/config.php` et y mettre la même clé d'API que le site
  (`API_KEY` de `config.php`). La base `gestion` se crée au premier chargement.
- **MAMP** (localhost:8888, MySQL localhost:8889, root / root) : dans `bureau/config.php`, `BUREAU_API_URL`
  = `http://localhost:8888/<dossier>/api`, `BUREAU_DB_PORT` = `'8889'`, `BUREAU_DB_PASS` = `'root'` (README,
  « Installer chez le professeur »).
- **En ligne** : rien à faire. Le Dockerfile crée `bureau/config.php`, qui lit `API_KEY` et `DB_*` dans Render ;
  le Bureau appelle l'API à l'intérieur du conteneur (`URL_INTERNE`).
- **Premier agent** : à la première ouverture, la page de connexion propose de créer le compte ; elle demande la
  **clé d'API** du site, pour que personne d'autre ne puisse s'approprier le Bureau.
- **Autres agents** : page **Agents** (tiroir « Autres outils ») : ajouter un collègue ou un compte de démonstration, retirer un agent (ses dossiers restent, sans responsable). Mots de passe hachés par `password_hash()`.

## Sécurité

Session séparée de celle du site (`BUREAU`), cookie `HttpOnly` + `SameSite=Lax`, jeton CSRF sur tous les formulaires
(déconnexion comprise), `session_regenerate_id()` à la connexion, requêtes préparées, échappement des sorties,
dossier `bureau/includes` bloqué en ligne, pages non indexées (`noindex`).
