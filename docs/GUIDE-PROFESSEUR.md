# Guide technique — ConseilPlus+ et Le Bureau

Ce guide s'adresse au correcteur du cours « API PHP ». Il explique en dix minutes comment le projet fonctionne et
comment le tester en ligne, sans rien installer.

## Les adresses

| Application | Adresse | Rôle |
|---|---|---|
| Le site vitrine | https://conseilplus.onrender.com | Ce que voit le client : conseils, rendez-vous, Mon dossier |
| Le Bureau (logiciel de gestion) | https://conseilplus-bureau-k8w7.onrender.com | Le back-office des agents du cabinet |
| La documentation de l'API | https://conseilplus.onrender.com/developpeurs.php | Toutes les routes, avec un bouton « Essayer » |

Les deux applications sont hébergées gratuitement sur Render. Après une longue inactivité, la première page peut mettre
30 à 60 secondes à répondre : c'est le réveil du serveur, pas une panne.

## Se connecter

- **Le Bureau** : le compte de démonstration vous est transmis avec ce document (identifiant et mot de passe).
  Il a les mêmes droits qu'un agent du cabinet.
- **Le site** : créez un compte client depuis « Mon dossier » (n'importe quelle adresse que vous consultez, pour
  recevoir les courriels du cabinet). Le compte est nécessaire pour prendre rendez-vous.

## Comment c'est construit

```
 Navigateur du client                         Navigateur de l'agent
        │                                              │
        ▼                                              ▼
 ┌──────────────┐   POST /api/contacts.php      ┌──────────────┐
 │ Site vitrine │ ───────────────┐              │  Le Bureau   │
 │  PHP + PDO   │                ▼              │  PHP + PDO   │
 └──────┬───────┘        ┌──────────────┐       └──────┬───────┘
        │                │   API REST   │◄─────────────┘
        ▼                │  api/*.php   │  GET / PATCH / DELETE
  Base « site »◄─────────┤ clé X-API-Key│  avec la clé X-API-Key
                         └──────────────┘
                                                Base « gestion »
```

- **Deux applications, deux bases.** Le Bureau ne lit jamais la base du site : tout passe par l'API, avec une clé
  (`X-API-Key`). Chaque appel est journalisé (page Statistiques du Bureau).
- **Codes HTTP justes** : `201` à la création, `422` pour un champ invalide (avec le détail), `401` sans clé,
  `403` avec une clé en lecture seule, `404`, `409` (créneau déjà pris), `429` (trop de demandes).
- **Statuts** d'une demande : `nouveau` (déposée sur le site) → `importe` (relevée par le Bureau) → `repondu`
  (réponse renvoyée au site, lisible dans Mon dossier).
- **Courriels** : accusé de réception et réponse du conseiller envoyés par l'API de Brevo.
- **Sécurité** : requêtes préparées partout, jetons CSRF, CSP stricte, cookies `HttpOnly`/`Secure`/`SameSite`,
  limite des essais de connexion, clés d'API hachées. Le code d'authentification du cours (`auth/`) n'a pas été modifié ;
  le Bureau, lui, utilise `password_hash()`.

Le détail : [README](../README.md) (exigences du sujet, fichier par fichier), [API](API.md), [Bureau](BUREAU.md),
[Déploiement](DEPLOIEMENT.md).

## Parcours 1 : une demande de conseil (le cœur du projet)

1. **Sur le site**, connecté, cliquez sur **Demander un conseil**. Remplissez la liasse et déposez-la.
   → `POST /api/contacts.php`, réponse `201`, statut `nouveau`. Un accusé de réception part par courriel.
2. **Dans le Bureau**, sur le Tableau, cliquez sur **Relever le courrier**.
   → `GET /api/contacts.php?statut=nouveau`, puis `PATCH` → `importe`. La demande apparaît épinglée sur le
   **tableau de liège**.
3. Cliquez sur **Répondre** sur la fiche. Le dossier s'ouvre sur la réponse officielle : « Rédiger une réponse »
   propose un texte (trois tons), que vous pouvez modifier. Envoyez.
   → courriel au client, puis `PATCH` → `repondu` avec la réponse.
4. **Retour sur le site**, dans **Mon dossier** : la réponse du cabinet est rangée sous « Mes conseils ».

## Parcours 2 : un rendez-vous (le tableau de la séance)

1. **Sur le site**, connecté, **Rendez-vous** : choisissez un jour et un horaire.
   → `POST /api/inscriptions.php`, `201` (ou `409` si le créneau vient d'être pris).
2. **Dans le Bureau**, **Synchro** : les inscriptions passent de `nouveau` à `importe`.
3. **Planning** et **Inscrits** : confirmez ou annulez le rendez-vous. Le statut et la réponse reviennent au site.
4. **Export** : la liste des inscrits en CSV (lisible par Excel).
5. Sur le site, **Mon dossier** affiche le rendez-vous et son statut.

## Le reste du Bureau

Rangé dans le tiroir **Autres outils** de la barre latérale :

- **Registre des dossiers** : toutes les demandes, filtres, recherche, affectation, échéance, notes internes, export CSV.
- **Le Petit Moyen** : relire et corriger le mot du lendemain avant sa publication sur le site.
- **Statistiques** : les appels à l'API par jour, ressource et code de réponse.
- **Journal** : chaque relevé du courrier et chaque synchronisation.
- **Clés d'API** : délivrer une clé à une autre application, avec ses droits (lecture, écriture), puis la révoquer.
- **Agents** : les comptes qui ont accès au Bureau.

Sur le Tableau, en bas : sauvegarde des deux bases en un clic, et purge des demandes classées depuis plus de six mois.

## Tester l'API à la main

```bash
# Public : un conseil au hasard (200)
curl https://conseilplus.onrender.com/api/conseils.php

# Protégé, sans clé : 401
curl -i https://conseilplus.onrender.com/api/contacts.php

# Description OpenAPI 3.1, à importer dans Postman ou Swagger UI
curl https://conseilplus.onrender.com/api/openapi.php
```

Une clé pour vos essais se délivre dans le Bureau, page **Clés d'API** (choisissez « lecture » pour ne rien modifier).

## Installer en local (MAMP)

La procédure complète est dans le [README](../README.md#installer-chez-le-professeur-mamp) : copier le dossier dans
`htdocs`, remplir `config.php` et `bureau/config.php`, ouvrir les deux adresses. Les bases et les tables se créent
seules au premier chargement, et le Bureau propose de créer le premier agent.

## Tests automatiques

À chaque push, GitHub Actions vérifie la syntaxe PHP, toutes les pages, et l'API sur une vraie base MySQL
(`tests/test_pages.php`, `tests/test_api.php`). En local : `php tests/test_api.php`.
