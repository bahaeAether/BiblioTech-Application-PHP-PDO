# Médiathèque — Application Web PHP & PostgreSQL

Application web de gestion d'une médiathèque développée avec **PHP**, **PDO**, **PostgreSQL** et **Docker Compose**.

Elle permet aux bibliothécaires de gérer le catalogue des ouvrages, leurs catégories et les prêts des adhérents.

## Fonctionnalités

- **Authentification**
  - Connexion avec nom d'utilisateur et mot de passe.
  - Déconnexion.
  - Protection des pages accessibles uniquement aux utilisateurs connectés.

- **Gestion des ouvrages**
  - Ajouter un ouvrage.
  - Consulter le catalogue.
  - Rechercher un ouvrage par titre ou auteur.
  - Modifier les informations d'un ouvrage.
  - Supprimer un ouvrage.

- **Gestion des catégories**
  - Associer plusieurs catégories à un ouvrage.
  - Modifier les catégories associées.

- **Gestion des prêts**
  - Consulter les prêts enregistrés.
  - Créer un prêt en sélectionnant un adhérent et un ouvrage.
  - Vérifier la disponibilité des exemplaires.
  - Mettre à jour automatiquement le stock lors d'un prêt.
  - Enregistrer le retour d'un ouvrage.
  - Calculer le statut du prêt : en cours, en retard ou rendu.

## Technologies utilisées

| Technologie    | Utilisation                           |
| -------------- | ------------------------------------- |
| PHP 8.4        | Développement backend                 |
| PostgreSQL 17  | Système de gestion de base de données |
| PDO            | Connexion et requêtes SQL             |
| HTML5          | Structure des pages                   |
| CSS3           | Mise en forme                         |
| Docker         | Conteneurisation                      |
| Docker Compose | Gestion des services                  |

## Prérequis

Avant de commencer, assurez-vous d'avoir installé :

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) sur Windows, ou Docker Engine sur Linux.
- Docker Compose V2 (commande `docker compose`).
- Git (facultatif, pour cloner le dépôt).

Aucune installation locale de PHP ou PostgreSQL n'est nécessaire.

## Installation et lancement

### 1. Récupérer le projet

Si vous utilisez Git :

```bash
git clone https://github.com/bahaeAether/BiblioTech-Application-PHP-PDO
cd BiblioTech-Application-PHP-PDO
```

Vous pouvez également télécharger le projet et ouvrir un terminal dans son dossier.

### 2. Démarrer Docker

Assurez-vous que Docker Desktop est lancé sur Windows, ou que le service Docker fonctionne sur Linux.

### 3. Exécuter le script d'installation

Le projet fournit deux scripts pour faciliter la configuration.

**Option A — Windows PowerShell**

Ouvrez PowerShell dans le dossier du projet et exécutez :

```powershell
.\setup.ps1
```

Si l'exécution des scripts est bloquée par la politique PowerShell, utilisez :

```powershell
powershell -ExecutionPolicy Bypass -File .\setup.ps1
```

**Option B — Linux ou Git Bash**

Dans un terminal ouvert à la racine du projet :

```bash
bash ./setup.sh
```

Sur Linux, vous pouvez également rendre le script exécutable :

```bash
chmod +x setup.sh
./setup.sh
```

### 4. Configurer la base de données

Le script vous demandera les informations suivantes :

- Nom de la base de données (par défaut : `mediatheque`).
- Nom d'utilisateur PostgreSQL.
- Mot de passe PostgreSQL.
- Confirmation du mot de passe.

Un fichier `.env` sera automatiquement créé à la racine du projet.

Il contiendra une configuration similaire à celle-ci :

```env
DB_HOST=db
DB_PORT=5432
DB_NAME=mediatheque
DB_USER=votre_utilisateur
DB_PASSWORD=votre_mot_de_passe
```

Les informations saisies sont utilisées pour configurer PostgreSQL et connecter PHP à la base de données.

**Important :** le fichier `.env` contient des identifiants sensibles. Il ne doit pas être partagé ni ajouté au dépôt Git.

Si un fichier `.env` existe déjà, le script vous proposera de le réutiliser.

### 5. Démarrage automatique

Après la configuration, le script :

1. Vérifie que Docker est disponible.
2. Crée le fichier `.env` si nécessaire.
3. Construit l'image PHP avec l'extension PDO PostgreSQL.
4. Démarre les conteneurs avec Docker Compose.
5. Attend que PostgreSQL soit prêt.
6. Vérifie l'état des conteneurs.

Une fois l'installation terminée, ouvrez :

**http://localhost:8080**

## Configuration Docker

Le fichier `compose.yaml` définit deux services :

| Service | Description                   | Port   |
| ------- | ----------------------------- | ------ |
| `web`   | Application PHP avec Apache   | `8080` |
| `db`    | Base de données PostgreSQL 17 | `5433` |

### Communication entre les conteneurs

PHP communique avec PostgreSQL en utilisant le nom du service Docker :

```env
DB_HOST=db
DB_PORT=5432
```

Le port `5432` est utilisé pour la communication interne entre les conteneurs.

Le port `5433` permet d'accéder à PostgreSQL depuis la machine hôte, par exemple avec un client SQL.

### Persistance des données

Les données PostgreSQL sont conservées dans un volume Docker nommé :

```yaml
volumes:
  postgres_data:
```

Cela permet de conserver les données même après l'arrêt ou la suppression des conteneurs.

Les scripts SQL présents dans le dossier `sql/` sont montés dans le répertoire d'initialisation PostgreSQL :

```yaml
- ./sql:/docker-entrypoint-initdb.d:ro
```

Ils sont exécutés lors de la première initialisation d'un volume de base de données vide.

## Commandes Docker utiles

Toutes les commandes suivantes doivent être exécutées depuis la racine du projet.

**Afficher l'état des conteneurs :**

```bash
docker compose ps
```

**Démarrer les services :**

```bash
docker compose up -d
```

**Reconstruire et démarrer les services :**

```bash
docker compose up --build -d
```

**Arrêter les services :**

```bash
docker compose stop
```

**Redémarrer les services :**

```bash
docker compose start
```

**Consulter les logs de l'application PHP :**

```bash
docker compose logs web
```

**Consulter les logs PostgreSQL :**

```bash
docker compose logs db
```

**Suivre les logs en temps réel :**

```bash
docker compose logs -f
```

**Arrêter et supprimer les conteneurs :**

```bash
docker compose down
```

Cette dernière commande ne supprime pas le volume PostgreSQL.

**Attention :** pour supprimer également le volume et toutes les données de la base :

```bash
docker compose down -v
```

Cette opération est destructive. Elle entraîne la suppression des données enregistrées et une nouvelle initialisation de la base au prochain démarrage. Ne l'exécutez pas si vous souhaitez conserver vos données.

## Structure du projet

```text
.
├── config/
│   ├── auth.php
│   └── database.php
│
├── docker/
│   └── php/
│       └── Dockerfile
│
├── public/
│   ├── view/
│   │   ├── header.php
│   │   └── footer.php
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── edit.php
│   ├── delete.php
│   ├── prets.php
│   ├── create_pret.php
│   └── return_pret.php
│
├── sql/
│   ├── schema.sql
│   └── seed.sql
│
├── tests/
│   └── manual-tests.md
│
├── .gitignore
├── compose.yaml
├── setup.sh
├── setup.ps1
└── README.md
```

## Dépannage

### Docker ne démarre pas

Vérifiez que Docker Desktop est lancé ou que le service Docker fonctionne.

```bash
docker info
```

### L'application n'est pas accessible

Vérifiez l'état des conteneurs :

```bash
docker compose ps
```

Consultez les logs :

```bash
docker compose logs
```

Vérifiez également que le port `8080` n'est pas déjà utilisé par une autre application.

### PostgreSQL n'est pas prêt

Consultez les logs :

```bash
docker compose logs db
```

Vérifiez l'état de PostgreSQL :

```bash
docker compose exec db pg_isready
```

### Erreur de connexion à la base de données

Vérifiez les variables du fichier `.env`, notamment :

- `DB_HOST` doit être `db`.
- `DB_PORT` doit être `5432`.
- Le nom de la base, l'utilisateur et le mot de passe doivent correspondre à la configuration PostgreSQL.

### Les tables ou les données initiales sont absentes

Les scripts d'initialisation SQL ne sont exécutés automatiquement que lorsque PostgreSQL initialise un volume vide.

Si le volume contient déjà une base de données, modifier `schema.sql` ou `seed.sql` ne relance pas automatiquement ces scripts.

## Sécurité

Le projet utilise plusieurs mécanismes de sécurité :

- Requêtes préparées avec PDO.
- Hachage des mots de passe.
- Vérification des sessions utilisateur.
- Validation des données reçues via les formulaires.
- Échappement des données affichées avec `htmlspecialchars()`.
- Contrôle des opérations sensibles avec la méthode HTTP POST.
- Gestion des erreurs sans afficher les détails techniques à l'utilisateur.

## Tests

Les tests manuels ont été réalisés avec succès sur les fonctionnalités principales :

- Authentification : 7/7 tests réussis.
- Gestion des ouvrages : 10/10 tests réussis.
- Gestion des prêts : 10/10 tests réussis.

**Total : 26/26 tests réussis.**

Le détail des scénarios et des résultats est disponible dans
[`tests/manual-tests.md`](tests/manual-tests.md).

## Auteur

Projet réalisé dans le cadre d'une formation en développement web.

**Projet :** Application de gestion d'une médiathèque
**Backend :** PHP / PDO
**Base de données :** PostgreSQL
**Environnement :** Docker Compose
