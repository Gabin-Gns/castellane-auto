# Castellane Auto

Site vitrine et application web de gestion développés dans le cadre de mon BTS SIO, spécialité SLAM.

![Technologies](https://skillicons.dev/icons?i=html,css,js,php,mysql&theme=light)

## Présentation

Castellane Auto est un projet destiné à faciliter la gestion quotidienne d'une auto-école tout en assurant sa présence sur Internet.

Il se compose d'un site vitrine accessible aux visiteurs et d'un espace d'administration sécurisé permettant de gérer les activités de l'établissement.

## Aperçu du projet

### Page d'accueil

![Accueil](docs/accueil/header%20%2B%20hero.png)

### Espace de connexion

![Connexion](docs/admin/connexion.png)

## Fonctionnalités

### Site vitrine

- Présentation de l'auto-école
- Consultation des formations et des permis
- Présentation des prestations
- Formulaire de contact

### Espace d'administration

- Authentification des administrateurs
- Gestion des élèves
- Gestion des moniteurs
- Gestion des véhicules et des modèles
- Gestion des disponibilités
- Planification des leçons de conduite
- Détection des conflits de réservation
- Consultation des bilans d'activité
- Gestion des messages de contact

## Technologies utilisées

| Technologie | Utilisation |
|---|---|
| HTML5 | Structure des pages |
| CSS3 | Mise en forme des interfaces |
| JavaScript | Interactions utilisateur |
| PHP | Traitements côté serveur |
| MySQL | Gestion des données |
| PDO | Communication avec la base de données |

## Architecture du projet

| Dossier | Contenu |
|---|---|
| admin/ | Interfaces d'administration |
| app/ | Fonctions et logique métier |
| assets/ | Images, feuilles de style et scripts |
| bdd/ | Fichiers de base de données |

## Sécurité

- Utilisation de requêtes préparées avec PDO
- Vérification des mots de passe hachés
- Gestion des sessions
- Validation des données côté serveur
- Échappement des données affichées

## Installation

### Prérequis

- PHP 8.4
- MySQL 8
- Apache
- Extension PDO MySQL
- Laragon ou environnement équivalent

### 1. Récupérer le projet

Cloner le dépôt depuis GitHub et placer le dossier
dans le répertoire web du serveur local.

### 2. Configurer la base de données

- Démarrer Apache et MySQL.
- Ouvrir phpMyAdmin.
- Créer une base de données vide nommée `castellane`.
- Importer le fichier `bdd/schema.sql`.

### 3. Configurer l'application

- Dupliquer le fichier `config.example.php`.
- Renommer la copie en `config.php`.
- Renseigner les paramètres de connexion à MySQL.

### 4. Accéder au site

Ouvrir l'adresse suivante dans le navigateur :

http://localhost/castellane-auto/

### Informations complémentaires

Pour des raisons de confidentialité, le dépôt ne contient
aucune donnée utilisateur ni aucun identifiant de connexion réel.

Un compte administrateur doit être créé dans la table `admin`
avec un mot de passe haché via la fonction PHP `password_hash()`
pour accéder à l'espace d'administration.

## Auteur

**Gabin Genais** — Développeur web

BTS SIO · Option SLAM

[GitHub](https://github.com/Gabin-Gns) · [LinkedIn](https://www.linkedin.com/in/gabin-genais/)