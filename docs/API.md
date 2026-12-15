# API REST MadaPapeterie

L'API expose les clients (`clients` dans les URL, table `customers` en base). Les exemples utilisent `http://localhost:8000`; adaptez l'hôte au déploiement. Toutes les réponses ont le type `application/json`, sauf les réponses `204` sans corps.

Les écritures acceptent un objet JSON avec `name`, `email`, `phone`, `address` et `city`. `name`, `email` et `phone` sont obligatoires. Les suppressions sont logiques : le client disparaît des listes actives mais reste dans la corbeille.

## Version 1 (dépréciée)

| Verbe et route | Description | Réponses |
|---|---|---|
| `GET /api/v1/clients` | Liste tous les clients actifs | 200 |
| `GET /api/v1/clients/{id}` | Lit un client | 200, 404 |
| `POST /api/v1/clients` | Crée un client; renvoie `Location` | 201, 400 |
| `PUT /api/v1/clients/{id}` | Remplace les champs modifiables | 200, 400, 404 |
| `DELETE /api/v1/clients/{id}` | Supprime logiquement un client, sans corps | 204, 404 |

### Liste

```bash
curl -i http://localhost:8000/api/v1/clients
```

Le corps est un tableau JSON direct :

```json
[{"id":1,"name":"Rakoto Jean","email":"rakoto.jean@example.mg","phone":"034 12 345 67","address":"Lot II B 12 Antanimena","city":"Antananarivo","deleted_at":null,"created_at":"2026-12-11 06:27:16","updated_at":"2026-12-11 06:27:16"}]
```

### Lire un client

```bash
curl -i http://localhost:8000/api/v1/clients/1
```

Réponse `200` : le même objet client que dans la liste. Pour un identifiant inexistant, réponse `404` :

```json
{"erreur":"Client introuvable"}
```

### Créer un client

```bash
curl -i -X POST http://localhost:8000/api/v1/clients \
  -H 'Content-Type: application/json' \
  -d '{"name":"Test API","email":"test-api@example.test","phone":"0341234567","address":"Analakely","city":"Antananarivo"}'
```

Réponse `201`, avec `Location: /api/v1/clients/{id}` et le client créé en corps :

```json
{"id":42,"name":"Test API","email":"test-api@example.test","phone":"0341234567","address":"Analakely","city":"Antananarivo","deleted_at":null,"created_at":"2026-12-15 08:44:34","updated_at":"2026-12-15 08:44:34"}
```

Un corps JSON invalide ou des champs invalides renvoient `400`, par exemple :

```json
{"erreur":"name : Le nom doit contenir entre 1 et 120 caractères. email : Adresse e-mail invalide. phone : Le téléphone doit contenir entre 6 et 20 caractères."}
```

### Modifier un client

```bash
curl -i -X PUT http://localhost:8000/api/v1/clients/42 \
  -H 'Content-Type: application/json' \
  -d '{"name":"Test API modifié","email":"test-api@example.test","phone":"0341234568","address":"Analakely","city":"Antananarivo"}'
```

Réponse `200` : l'objet client mis à jour, dans le même format v1. Un identifiant inexistant renvoie `404`; un corps ou des champs invalides renvoient `400`.

### Supprimer un client

```bash
curl -i -X DELETE http://localhost:8000/api/v1/clients/42
```

Réponse `204 No Content`, sans corps. Un identifiant absent ou déjà supprimé renvoie `404` avec `{"erreur":"Client introuvable"}`.

## Version 2

| Verbe et route | Description | Réponses |
|---|---|---|
| `GET /api/v2/clients?page=1&limite=10&city=Antananarivo` | Liste paginée; filtre facultatif par ville | 200 |
| `GET /api/v2/clients/{id}` | Lit un client au format v2 | 200, 404 |
| `POST /api/v2/clients` | Crée un client; renvoie `Location` | 201, 400 |
| `PUT /api/v2/clients/{id}` | Remplace les champs modifiables | 200, 400, 404 |
| `DELETE /api/v2/clients/{id}` | Supprime logiquement un client, sans corps | 204, 404 |

### Liste paginée et filtrée

```bash
curl -i 'http://localhost:8000/api/v2/clients?page=1&limite=1&city=Antananarivo'
```

Réponse `200` :

```json
{"data":[{"id":1,"name":"Rakoto Jean","email":"rakoto.jean@example.mg","telephone":"034 12 345 67","address":"Lot II B 12 Antanimena","city":"Antananarivo","createdAt":"2026-12-11 06:27:16","updatedAt":"2026-12-11 06:27:16"}],"meta":{"page":1,"limite":1,"total":5}}
```

`page` commence à 1; `limite` est bornée entre 1 et 100. Le filtre `city` est facultatif. `total` est le nombre de clients actifs correspondant au filtre.

### Lire un client

```bash
curl -i http://localhost:8000/api/v2/clients/1
```

Réponse `200` :

```json
{"id":1,"name":"Rakoto Jean","email":"rakoto.jean@example.mg","telephone":"034 12 345 67","address":"Lot II B 12 Antanimena","city":"Antananarivo","createdAt":"2026-12-11 06:27:16","updatedAt":"2026-12-11 06:27:16"}
```

Un identifiant inexistant renvoie `404` :

```json
{"erreur":{"code":"NOT_FOUND","message":"Client introuvable.","champs":{}}}
```

### Créer un client

```bash
curl -i -X POST http://localhost:8000/api/v2/clients \
  -H 'Content-Type: application/json' \
  -d '{"name":"Test API","email":"test-api-v2@example.test","phone":"0341234567","address":"Analakely","city":"Antananarivo"}'
```

Réponse `201`, avec `Location: /api/v2/clients/{id}` et l'objet v2 :

```json
{"id":43,"name":"Test API","email":"test-api-v2@example.test","telephone":"0341234567","address":"Analakely","city":"Antananarivo","createdAt":"2026-12-15 08:44:34","updatedAt":"2026-12-15 08:44:34"}
```

Un corps JSON invalide ou des champs invalides renvoient `400` avec les erreurs par champ :

```json
{"erreur":{"code":"VALIDATION","message":"Les données du client sont invalides.","champs":{"name":"Le nom doit contenir entre 1 et 120 caractères.","email":"Adresse e-mail invalide.","phone":"Le téléphone doit contenir entre 6 et 20 caractères."}}}
```

### Modifier un client

```bash
curl -i -X PUT http://localhost:8000/api/v2/clients/43 \
  -H 'Content-Type: application/json' \
  -d '{"name":"Test API modifié","email":"test-api-v2@example.test","phone":"0341234568","address":"Analakely","city":"Antananarivo"}'
```

Réponse `200` : l'objet v2 mis à jour. Un identifiant inexistant renvoie `404`; un corps ou des champs invalides renvoient `400` avec le format d'erreur v2.

### Supprimer un client

```bash
curl -i -X DELETE http://localhost:8000/api/v2/clients/43
```

Réponse `204 No Content`, sans corps. Un identifiant absent ou déjà supprimé renvoie `404` avec le format d'erreur v2.

Une route inconnue sous `/api`, par exemple `/api/v9/clients`, renvoie `404` en JSON :

```json
{"erreur":"Route API introuvable"}
```

## Différences v1 / v2

| Élément | v1 | v2 |
|---|---|---|
| Liste | Tableau JSON direct | Objet `{data, meta}` paginé |
| Téléphone | `phone` | `telephone` |
| Dates | `created_at`, `updated_at` | `createdAt`, `updatedAt` |
| Champ de suppression logique | `deleted_at` présent | Non exposé |
| Filtre/pagination | Aucun | Filtre `city`, paramètres `page`, `limite` |
| Erreurs | `{"erreur":"message"}` | Objet avec `code`, `message` et `champs` |
| Dépréciation | En-têtes `Deprecation`, `Sunset` et `Link` | Aucun en-tête de dépréciation |

## Dépréciation et migration

La v1 est déclarée dépréciée; son retrait prévu est le **30 juin 2027 à 23:59:59 GMT**. Toutes ses réponses portent `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` et `Link: </api/v2/clients>; rel="successor-version"`.

Pour migrer, lisez les listes v2 dans `data` et utilisez `meta` pour la pagination. Remplacez `phone` par `telephone`, les dates snake_case par camelCase et adaptez la gestion des erreurs au format objet `erreur`.
