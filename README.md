# Symfony 8 API Project

API REST Symfony 8 avec MySQL, JWT (LexikJWT) et validation stricte via DTOs et `#[MapRequestPayload]`.

## Prérequis
* PHP 8.2+
* Composer
* MySQL 8.0+
* OpenSSL (pour les clés JWT)

## Installation

1. **Cloner le projet** (si nécessaire)
2. **Installer les dépendances**
   ```bash
   composer install
   ```
3. **Configurer la Base de Données**
   Editez le fichier `.env` pour configurer votre accès MySQL :
   ```env
   DATABASE_URL="mysql://root:password@127.0.0.1:3306/symfony_api?serverVersion=8.0.32&charset=utf8mb4"
   ```
4. **Créer la Base de Données et les Migrations**
   ```bash
   php bin/console doctrine:database:create
   php bin/console make:migration
   php bin/console doctrine:migrations:migrate
   ```
   *Note : Le code des entités est déjà généré, `make:migration` va générer le fichier SQL.*

5. **Générer les clés JWT** (si ce n'est pas déjà fait)
   ```bash
   php bin/console lexik:jwt:generate-keypair
   ```

6. **Lancer le serveur**
   ```bash
   symfony server:start
   # ou
   php -S 127.0.0.1:8000 -t public
   ```

## Documentation API

### Authentification

*   **Inscription** : `POST /api/register`
    ```json
    { "email": "user@example.com", "password": "password" }
    ```
*   **Login** : `POST /api/login`
    ```json
    { "email": "user@example.com", "password": "password" }
    ```
    *Retourne un Token JWT à utiliser dans le header `Authorization: Bearer <token>` pour les requêtes sécurisées.*

### Articles

*   **Lister (Public)** : `GET /api/articles`
    *   Filtre : Seuls les articles `published` sont retournés.
*   **Voir (Public/Privé)** : `GET /api/articles/{id}`
    *   Public : si `published`.
    *   Auteur : voir toujours (même `draft` - *Note: implémentation stricte actuelle : 404 si draft et public*).
*   **Créer (Auth)** : `POST /api/articles`
    ```json
    {
      "titre": "Mon Article",
      "content": "Contenu de l'article...",
      "categorieId": 1
    }
    ```
    *Status forcé à `draft`.*
*   **Modifier (Auteur)** : `PUT /api/articles/{id}`
    ```json
    {
      "titre": "Titre Modifié",
      "content": "Contenu modifié...",
      "categorieId": 1
    }
    ```
*   **Supprimer (Auteur)** : `DELETE /api/articles/{id}`
*   **Changer Status (Admin)** : `PATCH /api/articles/{id}/status`
    ```json
    { "status": "published" }
    ```

### Commentaires

*   **Lister (Public)** : `GET /api/articles/{id}/comments`
*   **Créer (Auth)** : `POST /api/articles/{id}/comments`
    ```json
    { "content": "Super article !" }
    ```

## Structure
*   `src/Entity` : Classes ORM (User, Article, Categorie, Commentaire).
*   `src/Dto` : Objets de transfert de données et validation strictes.
*   `src/Controller` : Logique API utilisant `#[MapRequestPayload]`.
*   `src/Security` : `ArticleVoter` pour les permissions complexes.
# API-symfony-simple-project
