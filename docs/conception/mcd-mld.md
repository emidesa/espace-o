# Espace O+ : modèle de données

Méthode Merise : règles de gestion, dictionnaire de données, **MCD** (modèle conceptuel, indépendant de la technique), puis **MLD** (modèle logique relationnel, cible MySQL 8 / Doctrine).

Source : cahier des charges (sections 4 à 9, 11 et 13) et tickets Jira EOS-18 à EOS-51.

Les noms des tables et des colonnes sont en anglais, comme le code (voir la section 5) ; la documentation reste en français.

## 1. Règles de gestion

| # | Règle | Source |
|---|---|---|
| RG1 | Un utilisateur s'inscrit avec un pseudonyme unique, un email unique, un mot de passe (12 caractères minimum), un niveau de confort (1, 2 ou 3, sans valeur par défaut), l'attestation « au moins 15 ans » et l'acceptation des CGU. | CDC 5.1 |
| RG2 | Un utilisateur a **un seul** rôle : `ROLE_USER`, `ROLE_MODERATOR` ou `ROLE_ADMIN` (hiérarchisés). | CDC 4 |
| RG3 | Un compte non vérifié ou bloqué ne peut ni publier, ni proposer, ni signaler, ni ajouter de favori. | CDC 4 |
| RG4 | Le niveau de confort de l'utilisateur est privé ; il est modifiable. | CDC 2, 5.10 |
| RG5 | Une catégorie contient plusieurs sous-catégories ; une sous-catégorie appartient à une seule catégorie. | CDC 6 |
| RG6 | Un lieu appartient à **exactement une** sous-catégorie ; sa catégorie s'en déduit. | CDC 6 |
| RG7 | Un critère s'applique à plusieurs sous-catégories avec un poids (1, 2 ou 3) ; une sous-catégorie a de 3 à 5 critères. | CDC 6 |
| RG8 | Un critère propose exactement trois options, de score 1, 2 et 3. | CDC 6 |
| RG9 | Un lieu est proposé par un utilisateur ou importé depuis Acceslibre (sans auteur). Il est créé « en attente » ; un modérateur le valide ou le refuse avec un motif. | CDC 5.6, 8 |
| RG10 | Un utilisateur publie **au plus un** avis par lieu : note de 1 à 5 obligatoire, commentaire facultatif de 500 caractères maximum. | CDC 5.5 |
| RG11 | Un avis répond facultativement aux critères de la sous-catégorie du lieu : au plus une option par critère. | CDC 5.5 |
| RG12 | Le niveau d'un lieu est calculé à partir des seules réponses aux critères des avis visibles ; la note sur 5 n'intervient jamais. | CDC 7 |
| RG13 | Un avis a au plus 3 photos, cachées jusqu'à leur validation. | CDC 5.5 |
| RG14 | Un utilisateur propose des photos de lieu ; une seule proposition **en attente** par utilisateur et par lieu ; une photo validée devient la photo courante et remplace la précédente. | CDC 5.7 |
| RG15 | Un utilisateur met des lieux en favoris, une seule fois par lieu. | CDC 5.8 |
| RG16 | Un signalement vise **soit** un lieu, **soit** un avis ; un seul signalement par utilisateur et par cible. | CDC 5.9 |
| RG17 | Chaque décision de modération est enregistrée avec son auteur, sa date, sa cible et son motif. | CDC 8 |
| RG18 | À la suppression d'un compte, les données personnelles et les favoris sont supprimés ; les avis restent, sous le libellé « Anonyme ». | CDC 5.1, 11 |

## 2. Dictionnaire de données

| Code | Signification | Type | Contrainte |
|---|---|---|---|
| pseudo | Pseudonyme | VARCHAR(30) | unique, obligatoire |
| email | Adresse email | VARCHAR(180) | unique, obligatoire |
| password | Empreinte du mot de passe | VARCHAR(255) | haché par le hasher Symfony, jamais en clair |
| role | Rôle unique | VARCHAR(20) | `ROLE_USER`, `ROLE_MODERATOR`, `ROLE_ADMIN` |
| comfort_level (user) | Niveau de l'utilisateur | SMALLINT UNSIGNED | 1 à 3 (CHECK), obligatoire |
| is_verified / is_blocked | Email vérifié / compte bloqué | BOOLEAN | défaut faux |
| cgu_accepted_at | Preuve du consentement | DATETIME | obligatoire |
| last_login_at | Dernière connexion | DATETIME | nullable ; sert à supprimer les comptes inactifs |
| label | Libellé (catégorie, sous-catégorie, critère, option) | VARCHAR(100) | obligatoire |
| slug | Identifiant lisible dans les URL | VARCHAR(100) | unique |
| illustration | Image de repli d'une catégorie | VARCHAR(255) | obligatoire |
| question | Question posée pour un critère | VARCHAR(255) | obligatoire |
| score | Score d'une option | SMALLINT UNSIGNED | 1 à 3 (CHECK) |
| weight | Poids d'un critère dans une sous-catégorie | SMALLINT UNSIGNED | 1 à 3 (CHECK) |
| location | Coordonnées du lieu | POINT SRID 4326 | obligatoire, index spatial |
| status (place, review, photos) | État de modération | VARCHAR(20) | `pending`, `approved`, `rejected` |
| status (report) | État du signalement | VARCHAR(20) | `pending`, `processed`, `dismissed` |
| refusal_reason | Motif d'un refus | VARCHAR(255) | obligatoire si `rejected` |
| comfort_level (place) | Niveau calculé du lieu | SMALLINT UNSIGNED | 1 à 3 (CHECK), NULL = « À évaluer » |
| comfort_score | Score pondéré du lieu | DECIMAL(3,2) | 1,00 à 3,00, nullable |
| review_count | Nombre d'avis visibles | INT UNSIGNED | défaut 0 |
| criteria_review_count | Avis ayant répondu aux critères | INT UNSIGNED | défaut 0 ; « Peu d'avis » si < 5 |
| average_rating | Moyenne des notes sur 5 | DECIMAL(3,2) | nullable |
| rating | Note d'un avis | SMALLINT UNSIGNED | 1 à 5 (CHECK), obligatoire |
| comment (review) | Texte libre | VARCHAR(500) | nullable |
| file_name | Nom de fichier aléatoire | VARCHAR(255) | unique |
| reason (report) | Motif du signalement | VARCHAR(30) | `incorrect_information`, `closed_place`, `inappropriate_content`, `spam`, `other` |
| comment (report) | Précision | VARCHAR(500) | obligatoire si `reason = other` |
| action, target_type | Journal de modération | VARCHAR(30) | énumérations PHP |

## 3. MCD

![MCD Espace O+ en notation Merise](mcd.png)

Le cahier des charges compte **14 entités métier**. En Merise, elles se répartissent en **11 entités** et **3 associations porteuses de données** : WEIGHS (`weight`), ANSWERS et FAVORITE (`added_at`). Dans le MLD, chacune de ces associations devient une table, et une entité Doctrine.

### Cardinalités

Lecture : « une occurrence de l'entité participe (min,max) fois à l'association ».

| Association | Côté A | Côté B | Remarque |
|---|---|---|---|
| CONTAINS | CATEGORY (1,n) | SUBCATEGORY (1,1) | RG5 |
| CLASSIFIES | SUBCATEGORY (0,n) | PLACE (1,1) | RG6 |
| WEIGHS (weight) | SUBCATEGORY (3,5) | CRITERION (1,n) | RG7 |
| OFFERS | CRITERION (3,3) | CRITERION_OPTION (1,1) | RG8 |
| PROPOSES_PLACE | USER (0,n) | PLACE (0,1) | 0 = lieu importé ou auteur anonymisé |
| WRITES | USER (0,n) | REVIEW (0,1) | 0 = auteur anonymisé (RG18) |
| RECEIVES | PLACE (0,n) | REVIEW (1,1) | |
| ANSWERS | REVIEW (0,n) | CRITERION_OPTION (0,n) | au plus une option par critère et par avis (RG11) |
| ILLUSTRATES | REVIEW (0,3) | REVIEW_PHOTO (1,1) | RG13 |
| SHOWS | PLACE (0,n) | PLACE_PHOTO (1,1) | |
| PROPOSES_PHOTO | USER (0,n) | PLACE_PHOTO (0,1) | |
| FAVORITE (added_at) | USER (0,n) | PLACE (0,n) | RG15 |
| SUBMITS | USER (0,n) | REPORT (0,1) | |
| TARGETS_PLACE | PLACE (0,n) | REPORT (0,1) | exactement une des deux cibles (RG16) |
| TARGETS_REVIEW | REVIEW (0,n) | REPORT (0,1) | |
| TAKES | USER (0,n) | MODERATION_DECISION (0,1) | 0 = modérateur supprimé |

### Choix de modélisation à justifier

- **ANSWERS relie REVIEW à CRITERION_OPTION**, et non à CRITERION : le critère se déduit de l'option choisie. La règle « une réponse par critère et par avis » est une contrainte d'intégrité ; on ne peut pas la dessiner en Merise. Le MLD la garantit (section 4).
- **Cible du signalement** (question laissée ouverte par le CDC) : il y a deux associations, TARGETS_PLACE et TARGETS_REVIEW, avec une contrainte « exactement une ». J'écarte l'héritage (une entité « cible » commune) : il complique le modèle pour seulement deux types de cible. J'écarte aussi une cible polymorphe `type + id` : elle perd l'intégrité référentielle.
- **Cible de la décision de modération** : à l'inverse, j'utilise ici un couple `target_type + target_id`, sans association. Le journal vise six types de cible (lieu, avis, photo d'avis, photo de lieu, signalement, utilisateur). Surtout, il doit **survivre à la suppression** du contenu visé : il est conservé un an (CDC 13), et une clé étrangère l'en empêcherait.
- **Note et niveau** : la note sur 5 (`rating`) et le niveau de confort (1 à 3, calculé) sont deux données distinctes ; seul le niveau se compare à celui de l'utilisateur.

## 4. MLD

Règles de passage :
- une association **x,n – 1,1** donne une clé étrangère `NOT NULL` côté 1,1 ;
- une association **x,n – 0,1** donne une clé étrangère nullable ;
- une association **n,n** donne une table de liaison dont la clé primaire est composée des deux clés étrangères.

`#` = clé étrangère, **gras** = clé primaire. Toutes les clés sont `INT UNSIGNED`.

- **user** (**id**, pseudo, email, password, role, comfort_level, is_verified, is_blocked, cgu_accepted_at, created_at, last_login_at NULL)
  - `uniq_user_pseudo`, `uniq_user_email`
  - `chk_user_comfort_level` : comfort_level BETWEEN 1 AND 3
- **category** (**id**, label, slug, illustration) — `uniq_category_slug`
- **subcategory** (**id**, label, slug, #category_id NOT NULL)
  - `uniq_subcategory_slug` : le slug doit être distinct d'une catégorie à l'autre, car « Autre » existe partout (`autre-sante`, `autre-sport`…)
  - `uniq_subcategory_label (category_id, label)`
- **criterion** (**id**, label, question) — `uniq_criterion_label`
- **criterion_option** (**id**, label, score, #criterion_id NOT NULL)
  - `uniq_criterion_option_score (criterion_id, score)`
  - `uniq_criterion_option_id_criterion (id, criterion_id)` : cible de la clé étrangère composite de `criterion_answer`
  - `chk_criterion_option_score` : score BETWEEN 1 AND 3
  - le nom `option` est un mot réservé de MySQL, d'où `criterion_option`
- **criterion_weight** (**#subcategory_id, #criterion_id**, weight)
  - `chk_criterion_weight_weight` : weight BETWEEN 1 AND 3
- **place** (**id**, name, address, postal_code, city, location, status, refusal_reason NULL, acceslibre_id NULL, comfort_level NULL, comfort_score NULL, review_count, criteria_review_count, average_rating NULL, created_at, updated_at, #subcategory_id NOT NULL, #author_id NULL)
  - `location POINT NOT NULL SRID 4326`
  - `uniq_place_acceslibre_id` : plusieurs NULL sont autorisés ; empêche le double import (EOS-34)
  - `chk_place_comfort_level` : comfort_level BETWEEN 1 AND 3
- **review** (**id**, rating, comment NULL, status, refusal_reason NULL, created_at, updated_at, #place_id NOT NULL, #author_id NULL)
  - `uniq_review_author_place (author_id, place_id)` : RG10. Plusieurs avis anonymisés, à `author_id` NULL, restent possibles.
  - `chk_review_rating` : rating BETWEEN 1 AND 5
- **criterion_answer** (**#review_id, #criterion_id**, #option_id NOT NULL)
  - la clé primaire `(review_id, criterion_id)` assure RG11
  - clé étrangère composite `(option_id, criterion_id)` vers `criterion_option (id, criterion_id)` : l'option choisie appartient forcément au critère
- **review_photo** (**id**, file_name, status, uploaded_at, #review_id NOT NULL) — `uniq_review_photo_file_name`
- **place_photo** (**id**, file_name, status, is_current, uploaded_at, #place_id NOT NULL, #author_id NULL, pending_key, current_key)
  - `uniq_place_photo_file_name`
  - `pending_key` est une colonne générée, calculée comme `IF(status = 'pending', 1, NULL)` ; `uniq_place_photo_pending (place_id, author_id, pending_key)` assure RG14 : une proposition en attente par couple
  - `current_key` est une colonne générée, calculée comme `IF(is_current, 1, NULL)` ; `uniq_place_photo_current (place_id, current_key)` assure une seule photo courante par lieu
- **favorite** (**#user_id, #place_id**, added_at)
- **report** (**id**, reason, comment NULL, status, created_at, processed_at NULL, #author_id NULL, #place_id NULL, #review_id NULL)
  - `chk_report_target` : `(place_id IS NULL) <> (review_id IS NULL)`
  - `chk_report_comment` : `reason <> 'other' OR comment IS NOT NULL`
  - `uniq_report_place (author_id, place_id)` et `uniq_report_review (author_id, review_id)` : RG16 (les NULL ne se gênent pas)
- **moderation_decision** (**id**, action, reason NULL, target_type, target_id, decided_at, #moderator_id NULL)
- **reset_password_request** (**id**, selector, hashed_token, requested_at, expires_at, #user_id NOT NULL) : table technique de ResetPasswordBundle, hors MCD métier. La vérification d'email passe par une URL signée et ne crée pas de table.

### Index

| Index | Usage |
|---|---|
| `SPATIAL idx_place_location (location)` | recherche « autour de moi » et carte : `ST_Distance_Sphere`, `MBRContains` (EOS-36, EOS-38) |
| `idx_place_status (status)` | files du back-office, exclusion des lieux refusés |
| `idx_place_name (name)` | recherche par nom (EOS-35) |
| `idx_place_comfort_level (comfort_level)` | filtre « Adaptés à mon niveau », tri |
| `idx_review_place_status (place_id, status)` | avis visibles d'une fiche, recalcul du niveau |
| `idx_report_status`, `idx_review_photo_status`, `idx_place_photo_status` | files du back-office |
| `idx_moderation_decision_target (target_type, target_id)` | historique d'un contenu |

Chaque clé étrangère est aussi indexée (MySQL le fait automatiquement).

### Suppressions (`ON DELETE`)

| Clé étrangère | Action | Raison |
|---|---|---|
| subcategory, criterion_option, criterion_weight, criterion_answer → référentiel | RESTRICT | le référentiel n'est modifié que par fixtures |
| review.place_id, place_photo.place_id, favorite.place_id | CASCADE | un lieu supprimé emporte son contenu |
| criterion_answer.review_id, review_photo.review_id | CASCADE | les fichiers sont supprimés par VichUploader |
| review.author_id, place.author_id, place_photo.author_id, report.author_id, moderation_decision.moderator_id | SET NULL | anonymisation (RG18) |
| favorite.user_id, reset_password_request.user_id | CASCADE | données personnelles |
| report.place_id, report.review_id | RESTRICT | MySQL interdit `CASCADE` ou `SET NULL` sur une colonne utilisée par un CHECK ; le service de suppression retire d'abord les signalements, dans la même transaction |

À la suppression du compte (EOS-31), le service supprime aussi les propositions de photo **en attente** de l'utilisateur, puis l'utilisateur lui-même, dans une transaction.

## 5. Règles de nommage

| Élément | Règle | Exemple |
|---|---|---|
| Tables, colonnes | anglais, `snake_case`, singulier | `subcategory`, `created_at` |
| Entités Doctrine | anglais, `PascalCase`, singulier | `Subcategory`, `ModerationDecision` |
| Propriétés PHP | `camelCase` | `createdAt`, `comfortLevel` |
| Clé primaire | `id`, entier auto-incrémenté ; clé composée pour les tables de liaison | `id`, `(user_id, place_id)` |
| Clé étrangère | `<rôle>_id` (le rôle, pas la table, s'il diffère) | `author_id`, `moderator_id` |
| Booléens | préfixe `is_` | `is_verified`, `is_current` |
| Dates | suffixe `_at`, type `DATETIME` (immuable en PHP) | `added_at`, `last_login_at` |
| Compteurs | suffixe `_count` | `review_count` |
| Énumérations | `VARCHAR` en base, enum PHP *backed*, valeurs en `snake_case` | `pending`, `closed_place` |
| Contraintes | `uniq_<table>_<objet>`, `idx_<table>_<objet>`, `chk_<table>_<objet>` ; les clés étrangères gardent le nom généré par Doctrine | `uniq_review_author_place` |
| Documentation, messages | français | |

## 6. Choix de conception

1. **Valeurs dénormalisées** : `comfort_level`, `comfort_score`, `review_count`, `criteria_review_count` et `average_rating` du lieu sont recalculées par le service de calcul (EOS-39), dans la transaction de chaque ajout, modification, suppression ou masquage d'avis. Elles évitent un calcul pondéré à chaque recherche, à chaque tri et pour chacun des 200 marqueurs de la carte.
2. **Avis visibles** : un avis compte dans le calcul s'il est `pending` ou `approved`. Il est publié immédiatement et modéré ensuite ; un avis `rejected` est masqué.
3. **Un seul rôle** : la colonne `role` contient une seule valeur (CDC 4). `User::getRoles()` renvoie `[$this->role]`, et la hiérarchie des rôles de Symfony ajoute les droits hérités.
4. **`POINT` en SRID 4326** : `ST_Distance_Sphere` renvoie des mètres. L'index spatial exige une colonne `NOT NULL` avec un SRID. En SRID 4326, MySQL attend l'ordre (latitude, longitude). Doctrine n'a pas de type `POINT` natif : il faut un type DBAL personnalisé.
5. **Colonnes générées** (`pending_key`, `current_key`) : MySQL ne propose pas d'index unique partiel (`WHERE status = 'pending'`), et une colonne générée valant NULL hors du cas visé produit le même effet. Elles sont écrites dans la migration et non mappées par Doctrine. La règle est aussi vérifiée par un validateur Symfony, pour renvoyer un message clair.
6. **Clés composées** pour `favorite`, `criterion_weight` et `criterion_answer` : la clé primaire porte elle-même la contrainte d'unicité, sans colonne `id` inutile. Doctrine les gère avec deux `#[ORM\Id]` sur les relations.
7. **Règles non exprimables en base**, vérifiées dans le code et couvertes par des tests :
   - 3 photos maximum par avis ;
   - réponses limitées aux critères de la sous-catégorie du lieu ;
   - 3 à 5 critères par sous-catégorie (test des fixtures) ;
   - un modérateur ne traite pas son propre contenu (voter).
8. **Conservation (RGPD)** : `last_login_at` permet de supprimer les comptes inactifs. Une commande planifiée supprime les signalements traités et les décisions de plus d'un an ; les photos refusées sont supprimées immédiatement.
