# Daral bi

Place de marché en ligne pour le bétail au Sénégal. Les éleveurs publient moutons, chèvres et bovins ; les acheteurs comparent, réservent et suivent leur commande.

En wolof, le *daral* est le marché au bétail.

> Projet de démonstration : les comptes, les annonces et les commandes sont fictifs. Les paiements Wave et Orange Money sont **simulés**, et aucune somme n'est jamais débitée.

![Accueil de Daral bi](docs/captures/accueil.webp)

| Annonces | Fiche d'une bête |
|---|---|
| ![Liste des annonces avec filtres](docs/captures/annonces.webp) | ![Fiche détaillée d'une annonce](docs/captures/fiche.webp) |
| **Commande (paiement simulé)** | **Suivi des commandes** |
| ![Passage de commande](docs/captures/commande.webp) | ![Suivi des commandes de l'acheteur](docs/captures/mes-commandes.webp) |
| **Espace vendeur** | **Administration** |
| ![Tableau de bord du vendeur](docs/captures/espace-vendeur.webp) | ![Statistiques de l'administration](docs/captures/administration.webp) |

## Origine

Daral bi est d'abord un projet de groupe, développé dans le dépôt [Daral-Bi-Vente-de-betails](https://github.com/m0hameddiagne/Daral-Bi-Vente-de-betails). Ce dépôt en reprend tout l'historique Git, donc les contributions de chaque membre restent visibles, puis le réécrit pour corriger la sécurité, compléter les parcours restés inachevés et refaire le design.

## Fonctionnalités

**Acheteurs**
- Recherche par mot-clé, espèce, race, région et fourchette de prix, avec tri et pagination.
- Fiche détaillée : âge, poids, région, vendeur et badge « Vendeur vérifié ».
- Le numéro du vendeur n'est visible qu'une fois connecté.
- Favoris et panier.
- Commande avec Wave ou Orange Money (simulés), ou paiement à la livraison.
- Suivi de commande en quatre étapes ; annulation possible tant que le vendeur n'a pas confirmé.

**Vendeurs**
- Profil vendeur : nom de l'élevage, localisation, NINEA facultatif.
- Publication et modification d'annonces avec photo.
- Tableau de bord : visites et favoris par annonce, commandes reçues avec le téléphone de l'acheteur.
- Avancement des commandes : confirmée, en livraison, livrée.

**Administration**
- Statistiques : annonces par espèce, régions actives, commandes par état, annonces les plus vues.
- Vérification des vendeurs, modération des annonces et messages de contact.

**Cycle de vie d'une annonce**

| Événement | État de l'annonce |
|---|---|
| Publiée | disponible |
| Une commande est passée | réservée, donc retirée du panier des autres acheteurs |
| La commande est annulée | de nouveau disponible |
| La commande est livrée | vendue |

Le passage de « disponible » à « réservée » se fait dans une transaction, avec un verrou sur la ligne (`SELECT … FOR UPDATE`) : deux acheteurs ne peuvent pas réserver la même bête.

## Structure du projet

```
daral-bi/
├── public/                  Racine web : le seul dossier servi par le serveur
│   ├── index.php            Accueil
│   ├── annonces.php         Liste, filtres et recherche
│   ├── annonce.php          Fiche d'une bête
│   ├── panier.php           Panier
│   ├── commande.php         Passage de commande (paiement simulé)
│   ├── mes-commandes.php    Suivi et annulation
│   ├── favori.php           Ajout ou retrait d'un favori (POST)
│   ├── favoris.php          Liste des favoris
│   ├── connexion.php, inscription.php, deconnexion.php
│   ├── mot-de-passe-oublie.php, reinitialiser.php
│   ├── devenir-vendeur.php  Profil vendeur
│   ├── contact.php, faq.php, a-propos.php, conditions.php
│   ├── vendeur/             Espace vendeur : tableau de bord, formulaire d'annonce, suppression
│   ├── admin/               Administration : connexion, statistiques, modération
│   ├── assets/              css/app.css, js/app.js, img/favicon.svg
│   └── uploads/annonces/    Photos envoyées (non versionnées, jamais exécutées)
├── src/                     Code partagé, inaccessible depuis le web
│   ├── bootstrap.php        Point d'entrée : configuration, en-têtes de sécurité, chargements
│   ├── base.php             Connexion PDO, listes de référence, statuts
│   ├── securite.php         Session, jetons CSRF, limitation des tentatives
│   ├── auth.php             Utilisateur connecté, administrateur, contrôles d'accès
│   ├── format.php           Échappement, prix, dates, liens, messages, redirections
│   ├── annonces.php         Requêtes et carte d'annonce
│   ├── upload.php           Réception et contrôle des photos
│   └── vues/                layout.php, formulaires.php, silhouettes.php
├── database/
│   ├── schema.sql           Structure de la base
│   ├── demo.php             Données de démonstration fictives
│   └── install.php          Installation en ligne de commande
├── tests/
│   ├── parcours.test.js     Tests de bout en bout par requêtes HTTP
│   └── fixtures/photo.png   Image utilisée pour tester l'envoi de photos
├── docs/captures/           Captures d'écran du README
├── .github/workflows/ci.yml Vérification automatique à chaque push
├── config.example.php       Modèle de configuration (copié en config.local.php)
└── router.php               Routeur du serveur de développement PHP
```

Chaque page de `public/` commence par `require __DIR__ . '/../src/bootstrap.php';` puis contient son traitement (formulaire en POST) et son affichage.

## Installation locale

Prérequis : PHP 8.1 ou plus récent (extensions `pdo_mysql`, `fileinfo` et `mbstring`) et MySQL 8 ou MariaDB 10.4+. XAMPP convient.

```bash
git clone https://github.com/amarwade/Daral-Bi-vente-de-betails.git daral-bi
cd daral-bi
cp config.example.php config.local.php       # puis renseignez la base de données
php database/install.php --demo              # crée la base, l'administrateur et les données fictives
php -S 127.0.0.1:8080 -t public router.php   # ouvrez http://127.0.0.1:8080
```

`database/install.php` demande le mot de passe de l'administrateur (12 caractères minimum). Vous pouvez aussi le fournir dans la variable `DARAL_ADMIN_PASSWORD`. Pour tout effacer et recommencer : `php database/install.php --reset --demo`.

**Avec Apache (XAMPP)** : faites pointer le `DocumentRoot`, ou un hôte virtuel, sur `public/`. Si vous placez simplement le dossier dans `htdocs`, ouvrez `http://localhost/daral-bi/public/` ; le `.htaccess` racine interdit l'accès au reste du projet.

### Comptes de démonstration

Mot de passe commun : `demo-daral-2026`.

| E-mail | Rôle |
|---|---|
| `client@demo.example` | Acheteur, avec des commandes et des favoris |
| `bergerie@demo.example` | Vendeur vérifié |
| `ferme@demo.example` | Vendeur vérifié |
| `eleveur@demo.example` | Vendeur non vérifié |

Administration : `/admin/connexion.php`, identifiant `admin`, avec le mot de passe choisi à l'installation.

## Tests

Les tests de bout en bout (48 vérifications) parcourent le site comme un utilisateur, par requêtes HTTP : protections (CSRF, accès, fichiers sensibles, envoi de faux fichiers image, force brute, redirection ouverte), achat complet, réservation concurrente, droits des vendeurs, administration et réinitialisation du mot de passe.

```bash
export DARAL_ADMIN_PASSWORD='un-mot-de-passe-solide'
php database/install.php --reset --demo     # les tests partent d'une base de démonstration neuve
php -S 127.0.0.1:8080 -t public router.php  # dans un autre terminal
node tests/parcours.test.js                 # Node 18 ou plus récent, sans dépendance
```

GitHub Actions lance à chaque push la vérification de syntaxe PHP, l'installation sur MySQL 8 et ces tests.

## Sécurité

| Risque | Protection |
|---|---|
| Accès aux fichiers internes | Seul `public/` est servi ; configuration, code partagé, base et scripts restent hors de la racine web |
| Injection SQL | Requêtes préparées partout, sans émulation |
| XSS | Tout texte affiché passe par `e()` ; une CSP interdit les scripts et styles en ligne |
| CSRF | Jeton de session sur chaque formulaire POST ; les actions (suppression, déconnexion…) refusent le GET |
| Envoi de fichiers | Type lu dans le contenu (`finfo` et `getimagesize`), JPEG, PNG ou WebP seulement, 5 Mo au maximum, nom aléatoire et extension imposée. Le dossier `uploads/` n'exécute aucun script. |
| Mots de passe | `password_hash` ; jetons de réinitialisation à usage unique, valables une heure et stockés sous forme d'empreinte |
| Force brute | 5 essais par compte et par adresse IP sur 15 minutes (connexion, administration, mot de passe oublié, contact) |
| Session | Cookie `HttpOnly` et `SameSite=Lax`, mode strict, identifiant régénéré à la connexion |
| Accès | Contrôles côté serveur : un vendeur ne voit et ne modifie que ses annonces et ses commandes |
| Fuites | Erreurs journalisées, jamais affichées |
| Redirection ouverte | Le paramètre `retour` n'accepte qu'un chemin local |

## Design

Une seule couleur d'accent, le bleu nuit, en plusieurs nuances. Les annonces sans photo reçoivent une silhouette dessinée de l'espèce (mouton, chèvre, zébu). Typographie Bricolage Grotesque. Les animations (apparition au défilement, chiffres qui défilent, suivi qui se remplit) se désactivent quand l'appareil demande à réduire les animations. Le site s'adapte au téléphone, et le JavaScript n'y ajoute que du confort : il n'est pas nécessaire au fonctionnement.
