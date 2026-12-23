# Daral bi

Place de marché en ligne pour le bétail au Sénégal. Les éleveurs publient moutons, chèvres et bovins ; les acheteurs comparent, réservent et suivent leur commande.

En wolof, le *daral* est le marché au bétail.

> Projet de démonstration : les comptes, les annonces et les commandes sont fictifs. Les paiements Wave et Orange Money sont **simulés**, et aucune somme n'est jamais débitée.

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

## Sécurité

| Risque | Protection |
|---|---|
| Injection SQL | Requêtes préparées partout, sans émulation |
| XSS | Tout texte affiché passe par `e()` ; une CSP interdit les scripts et styles en ligne |
| CSRF | Jeton de session sur chaque formulaire POST ; les actions (suppression, déconnexion…) refusent le GET |
| Envoi de fichiers | Type lu dans le contenu (`finfo` et `getimagesize`), JPEG, PNG ou WebP seulement, 5 Mo au maximum, nom aléatoire et extension imposée. Le dossier `uploads/` n'exécute aucun script. |
| Mots de passe | `password_hash` ; jetons de réinitialisation à usage unique, valables une heure et stockés sous forme d'empreinte |
| Force brute | 5 essais par compte et par adresse IP sur 15 minutes (connexion, administration, mot de passe oublié, contact) |
| Session | Cookie `HttpOnly` et `SameSite=Lax`, mode strict, identifiant régénéré à la connexion |
| Accès | Contrôles côté serveur : un vendeur ne voit et ne modifie que ses annonces et ses commandes |
| Fuites | Erreurs journalisées, jamais affichées ; configuration, scripts internes et `.git` inaccessibles depuis le web |
| Redirection ouverte | Le paramètre `retour` n'accepte qu'un chemin local |

## Installation locale

Prérequis : PHP 8.1 ou plus récent (extensions `pdo_mysql`, `fileinfo` et `mbstring`) et MySQL 8 ou MariaDB 10.4+. XAMPP convient.

```bash
git clone <url-du-depot> daral-bi
cd daral-bi
cp config.example.php config.local.php   # puis renseignez la base de données
php install.php --demo                    # crée la base, l'administrateur et les données fictives
php -S 127.0.0.1:8080 router.php          # ouvrez http://127.0.0.1:8080
```

`install.php` demande le mot de passe de l'administrateur (12 caractères minimum). Vous pouvez aussi le fournir dans la variable `DARAL_ADMIN_PASSWORD`. Pour tout effacer et recommencer : `php install.php --reset --demo`.

Avec Apache (XAMPP), placez le dossier dans `htdocs`. Les fichiers `.htaccess` fournis appliquent les mêmes interdictions que `router.php`.

### Comptes de démonstration

Mot de passe commun : `demo-daral-2026`.

| E-mail | Rôle |
|---|---|
| `client@demo.example` | Acheteur, avec des commandes et des favoris |
| `bergerie@demo.example` | Vendeur vérifié |
| `ferme@demo.example` | Vendeur vérifié |
| `eleveur@demo.example` | Vendeur non vérifié |

Administration : `/admin/connexion.php`, identifiant `admin`, avec le mot de passe choisi à l'installation.

## Structure

```
index.php, annonces.php, annonce.php       Pages publiques
panier.php, commande.php, mes-commandes.php, favoris.php
connexion.php, inscription.php, mot-de-passe-oublie.php, reinitialiser.php
devenir-vendeur.php, contact.php, faq.php, a-propos.php, conditions.php
vendeur/        Espace vendeur : tableau de bord, formulaire d'annonce, suppression
admin/          Administration
inc/            Socle commun : base, session, CSRF, mise en page, envoi d'images
database/       Schéma SQL et données de démonstration
assets/         Feuille de style, script et icône
uploads/        Photos envoyées (non versionnées)
```

## Design

Le design s'inspire des cars rapides de Dakar : indigo profond, bleu, jaune vif, frises en dents de scie et prix peints sur des plaques jaunes. Typographie Bricolage Grotesque. Les annonces sans photo reçoivent un panneau peint au nom de l'espèce. Le site s'adapte au téléphone, et le JavaScript n'y ajoute que du confort : il n'est pas nécessaire au fonctionnement.
