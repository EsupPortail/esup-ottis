# OTTIS

> **Outil de Transcription et de Traduction Intelligente et Synchrone**

---

## À propos du projet

**OTTIS** est une solution open-source conçue pour faciliter la traduction instantanée dans un contexte pédagogique. Développée par l'équipe du projet (Nantes Université, Faculté des Sciences et Techniques), cette application permet de briser les barrières linguistiques entre enseignants et étudiants.

### Fonctionnalités principales

| Fonctionnalité | Description |
|---------------|-------------|
| **Reconnaissance vocale** | Capture et transcrit le discours de l'enseignant en temps réel |
| **Traduction multilingue** | Traduction du discours dans plus de 100 langues |
| **Synthèse vocale** | Restitution du discours traduit dans la langue de l'étudiant |
| **Chat multilingue** | Messagerie en temps réel (Server-Sent Events) avec traduction intégrée |
| **Prise de notes automatique** | Génération de notes multilingues à partir du discours |
| **Diffusion de présentations** | Affichage de présentations sous-titré (PowerPoint, Pdf) |
| **Interface bilingue** | Page de conférence traduite (français/anglais), changement de langue sans rechargement |
| **Interface auditeur** | Vue étudiant refondue (SPA, layout commun, RGAA 4.1) : sous-titres en direct, transcription téléchargeable (VO/traduite), pop-up de choix de langue |

### Cas d'usage

- **Cours magistraux** : Traduction simultanée pour les étudiants internationaux
- **Conférences** : Diffusion multilingue en temps réel
- **Travaux pratiques** : Assistance linguistique pour les étudiants
- **Réunions administratives** : Facilitation des échanges multiculturels

---

## Prérequis

### Environnement requis

| Composant | Version minimale | Description | Vérification |
|-----------|-----------------|-------------|--------------|
| **PHP** | 8.4 | Runtime PHP (requis par composer.json : `^8.4`) | `php -v` |
| **Composer** | 2.x | Gestionnaire de dépendances PHP | `composer --version` |
| **Node.js + npm** | 22.x (LTS) / 10.x | Outils qualité JS (ESLint, Prettier, Vitest) pour `make check` / `make test` — développement uniquement ; installés via `cd public/js && npm install` | `node -v && npm -v` |

### Outils CLI requis

| Outil | Version | Rôle | Installation |
|-------|---------|------|-------------|
| **Git** | 2.x | Contrôle de version | `sudo apt install git` |
| **Make** | 4.x | Exécution des tâches | `sudo apt install make` |
| **LibreOffice** | 7.x | **Requis** : conversion PPTX → PDF et ODP → PPTX (`soffice --headless`) | `sudo apt install libreoffice` |
| **ImageMagick** | 6.x ou 7.x | **Optionnel** : fallback PDF → Images si l'extension PHP `imagick` est absente | `sudo apt install imagemagick` |

### Serveur Web

| Serveur | Configuration requise | Fichier de configuration |
|---------|----------------------|-------------------------|
| **Apache** | Module rewrite activé | `.htaccess` (fourni) |
| **Nginx** | Configuration personnalisée | À adapter |


---

## Dépendances

### Dépendances PHP (Production)

| Dépendance | Version | Rôle | Utilisation |
|------------|---------|------|-------------|
| **php** | ^8.4 | Langage PHP | Runtime |
| **[vlucas/phpdotenv](https://github.com/vlucas/phpdotenv)** | ^5.5 | Chargement des variables d'environnement | Utilisée dans `src/Core/Bootstrap.php` |
| **[monolog/monolog](https://github.com/Seldaek/monolog)** | ^3.5 | Logging structuré | Utilisée dans `config/logging.php`, `src/Utils/Logger.php` |
| **[apereo/phpcas](https://github.com/apereo/phpCAS)** | ^1.6.2 | Authentification CAS (SSO) | Utilisée dans `src/Security/CasAuthenticator.php` |

### Extensions PHP requises

| Extension | Version | Rôle | Installation | Vérification |
|-----------|---------|------|-------------|--------------|
| **imagick** | latest | Conversion PDF → Images (méthode primaire) | `sudo apt install php-imagick` + `sudo phpenmod imagick` | `php -m \| grep imagick` |
| **curl** | — | Appels API traduction (DeepL) et phpCAS | `sudo apt install php-curl` | `php -m \| grep curl` |
| **dom, xml, simplexml, xmlreader/writer** | — | Lecture des PPTX/ODP, phpCAS | `sudo apt install php-xml` | `php -m \| grep dom` |
| **zip** | — | Extraction des archives PPTX/ODP | `sudo apt install php-zip` | `php -m \| grep zip` |
| **mbstring** | — | Chaînes multi-octets (`mb_substr`) | `sudo apt install php-mbstring` | `php -m \| grep mbstring` |
| **fileinfo, ctype** | — | Détection MIME (`finfo_*`) et validation de type (`ctype_digit`) | généralement incluses | `php -m` |


---

## Installation

### Cloner le dépôt

```bash
# HTTPS
git clone https://github.com/EsupPortail/esup-ottis.git

# ou SSH
git clone git@github.com:EsupPortail/esup-ottis.git

cd esup-ottis
```

### Installer les dépendances PHP (production)

```bash
# Installer Composer (si non installé)
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" && \
php composer-setup.php && \
php -r "unlink('composer-setup.php');" && \
mv composer.phar /usr/local/bin/composer

# Installer UNIQUEMENT les dépendances de production (pas de dev)
composer install --no-dev --optimize-autoloader

# Installer les extensions PHP requises
sudo apt-get install -y php-imagick php-curl php-xml php-zip php-mbstring
sudo phpenmod imagick
sudo systemctl restart apache2

# Installer les binaires externes requis
sudo apt-get install -y libreoffice curl
```

### Installer les dépendances de développement

```bash
composer install
```

### Configurer l'environnement

```bash
# Copier le fichier d'exemple
cp .env.example .env

# Configurer les variables nécessaires (voir section Configuration ci-dessous)
nano .env  # ou utiliser votre éditeur préféré

# IMPORTANT : Configurer les tokens API de traduction
cp tables/tokens.json.example tables/tokens.json
nano tables/tokens.json
```




---

## Configuration

### Fichier php.ini

upload_max_filesize = 50M
post_max_size = 50M
max_execution_time = 300
max_input_time = 300

# Imagick (pour la conversion PDF → Images)
# Vérifier que l'extension est chargée
extension=imagick


### Fichier ottis.conf

Un exemple complet et générique est fourni dans
[`examples/ottis.conf.example`](examples/ottis.conf.example) : copier le fichier vers
`/etc/php/<version>/fpm/pool.d/ottis.conf`, adapter les chemins (`/srv/ottis`,
`/run/php/ottis.sock`) et le propriétaire du pool, puis recharger FPM
(`sudo systemctl reload php<version>-fpm`).


### Fichier `.env`

Copiez `.env.example` en `.env` et configurez **uniquement** les variables suivantes :

```bash
# Configuration minimale requise pour la production
APP_ENV=production        # Obligatoire : development, staging, ou production

# Authentification CAS (true/false - voir section "Authentification CAS" ci-dessous)
CAS_ENABLED=false

# Serveur CAS (CAS_HOST obligatoire si CAS activé - voir section dédiée)
CAS_HOST=
CAS_PORT=
CAS_URL=

# CA pour la validation TLS du serveur CAS (requise hors développement)
CAS_CERT_PATH=/etc/ssl/certs/ca-certificates.crt

# Affiliations CAS autorisées (optionnel - défaut si absente : faculty,staff,employee,teacher,affiliate)
#CAS_ALLOWED_AFFILIATIONS=faculty,staff,employee,teacher,affiliate

# Mesure d'audience Matomo (voir section "Mesure d'audience (Matomo)" ci-dessous)
MATOMO_URL=
MATOMO_SITE_ID=

# Vitesse de traduction (voir section "Vitesse de traduction" ci-dessous)
CONFERENCE_TRANSLATION_PARTIAL_FREQ=5
AUDITOR_TRANSLATION_PARTIAL_FREQ=5

# Langues d'interface (voir section "Langues d'interface" ci-dessous)
CONFERENCE_UI_LANGUAGE=fr
AUDITOR_UI_LANGUAGE=en
```

> **Toute la configuration de la traduction se fait dans `tables/tokens.json`** (copiez `tables/tokens.json.example`) : choix du traducteur et tokens API. Le `.env` ne porte que les réglages d'infrastructure. Structure :
>
> ```json
> {
>   "WHICHTRANSLATOR": ["DEEPLFREE"],
>   "DEEPLFREETOKENS": ["votre_token_deepl_free"],
>   "DEEPLPROTOKENS": [],
>   "LIBRETRANSLATESERVER": ["https://translate.terraprint.co/translate"]
> }
> ```
>
> Les clés de configuration sont : `WHICHTRANSLATOR`, `DEEPLFREETOKENS`, `DEEPLPROTOKENS`, `LIBRETRANSLATESERVER` (défaut appliqué si absente ou vide).
> Les traducteurs utilisables en l'état sont `DEEPLPRO` (ou `DEEPL`) et `DEEPLFREE`.

### Configuration Apache

Le projet inclut un fichier `.htaccess` configuré pour :
- Rediriger toutes les requêtes vers `/public/`
- Gérer les exceptions (fichiers existants, `.well-known/`, etc.)

Assurez-vous que le module `rewrite` est activé :
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### Configuration du VirtualHost (exemple)

Un exemple complet est fourni dans
[`examples/ottis-vhost.conf.example`](examples/ottis-vhost.conf.example) : DocumentRoot
vers `public/`, socket FPM du pool (`/run/php/ottis.sock`), `AllowOverride All`.



### Authentification CAS (config/cas.php)

L'application s'appuie sur **apereo/phpcas** pour l'authentification centralisée (SSO). La configuration de base se trouve dans `config/cas.php` ; le serveur est surchargeable via le fichier `.env` :

```ini
CAS_ENABLED=true                      # Activation (unique interrupteur)
CAS_HOST=cas.mon-etablissement.fr     # OBLIGATOIRE si CAS activé (aucune valeur par défaut)
CAS_PORT=443                         # Port (optionnel, défaut générique : 443)
CAS_URL=/cas/                         # Contexte CAS (optionnel, défaut générique : /cas)
CAS_CERT_PATH=/etc/ssl/certs/ca-certificates.crt  # CA pour la validation TLS (requise hors développement)
CAS_ALLOWED_AFFILIATIONS=faculty,staff,employee,teacher,affiliate  # Affiliations autorisées (défaut si absente)
```

> **Important** : `CAS_HOST` est **obligatoire** dès que `CAS_ENABLED=true` : les valeurs de Nantes Université ne sont pas des valeurs par défaut. Sans hôte configuré, un avertissement est journalisé à chaque requête et l'authentification échoue avec une erreur explicite (les routes protégées renvoient alors une erreur).

- `CAS_PORT` / `CAS_URL` absents, vides ou invalides : défauts génériques `443` et `/cas` (avertissement en log si invalide).
- **Validation TLS** : `CAS_CERT_PATH` dans le `.env` (chemin du fichier CA, ex. `/etc/ssl/certs/ca-certificates.crt`, ou bundle d'une PKI interne). Renseigné, les tickets sont validés contre la CA (`phpCAS::setCasServerCACert`). Absent : la validation TLS est désactivée **uniquement en développement** (`development`, `dev`, `local`, `testing`) — hors développement, l'authentification est refusée avec une erreur explicite (fail-fast), jamais de validation silencieusement désactivée.
- Contournement du CAS en développement : `APP_ENV=dev` ou `APP_ENV=local`, ou `dev_mode = true` dans `config/cas.php` (utilisateur factice `ottis-dev-user`). NB : `APP_ENV=development` ne contourne pas le CAS.

- **Routes protégées** (CAS obligatoire) : `/`, `/conference`, `/conference/{roomId}`
- **Routes publiques** (sans CAS) : `/auditor`, `/auditor/{roomId}`, `/languages` (API)
  (`/subtitles` : alias de compatibilité, redirection 302 vers `/auditor`)
- **Filtrage par affiliation** : l'accès aux zones protégées exige une affiliation `eduPersonAffiliation` figurant dans `CAS_ALLOWED_AFFILIATIONS` (sinon HTTP 403). Absente ou vide : défaut `faculty,staff,employee,teacher,affiliate`. `affiliate` correspond notamment à un prestataire, à condition que le CAS renvoie exactement cette valeur.
- **Persistance de session** : la session PHP dure 8 h (cookie dédié) et est maintenue active pendant une conférence par un appel périodique à `/keepalive` (toutes les 10 minutes) ; si une reconnexion CAS devient nécessaire, elle est transparente (nettoyage du ticket, retour automatique à la page d'origine, salle conservée).
- **Reprise de salle** : un intervenant qui revient sur `/conference` retrouve sa salle la plus récente pendant 15 minutes après sa dernière activité (`RoomTokenManager::ROOM_RECOVERY_WINDOW = 900 s`, fenêtre rafraîchie par chaque heartbeat de la page conférence). Au-delà, une nouvelle salle lui est attribuée. À la reprise, le chat rejoue l'historique (SSE depuis l'index 0) et le transcript est rejoué dans les notebooks (`replayTranscriptHistory`, sans re-traduction).



### Mesure d'audience (Matomo)

OTTIS intègre le traceur Matomo, **désactivé par défaut**. L'activation se pilote par le fichier `.env` :

```ini
MATOMO_URL=https://analytics.mon-etablissement.fr/matomo.php   # URL complète du tracker
MATOMO_SITE_ID=42                                              # Identifiant du site
```

- `MATOMO_URL` absente, vide ou invalide, ou `MATOMO_SITE_ID` absent/invalide : Matomo reste désactivé — aucun script n'est émis côté client et le domaine n'apparaît pas dans la Content-Security-Policy.
- La CSP (émise par `public/index.php`) autorise automatiquement le domaine du tracker configuré dans `script-src` et `connect-src`.
- La page « Données personnelles » n'affiche la mention de mesure d'audience (avec le domaine du tracker) que si Matomo est activé.



### Vitesse de traduction (sous-titres partiels)

La fréquence des traductions intermédiaires (sous-titres en cours de dictée) se pilote par deux variables du fichier `.env`, une par rôle :

```ini
CONFERENCE_TRANSLATION_PARTIAL_FREQ=5    # côté intervenant
AUDITOR_TRANSLATION_PARTIAL_FREQ=5       # côté auditeur
```

| Valeur | Comportement |
|---|---|
| `0` | Chaque partiel est traduit (vitesse max, crédit DeepL max) |
| `N` (≥ 1) | 1 appel de traduction tous les N partiels |
| `none` | Aucune traduction intermédiaire : aucun texte non traduit n'est affiché, seul le texte final est traduit |

- Absente, vide ou invalide : `5` (comportement par défaut).
- Chaque variable est indépendante : conférence et auditor peuvent avoir des fréquences différentes.
- Les lignes finales (ajoutées au notebook) sont **toujours** traduites, quelle que soit la valeur.



### Langues d'interface (CONFERENCE_UI_LANGUAGE / AUDITOR_UI_LANGUAGE)

Langue d'affichage par défaut des pages, définie dans le fichier `.env` avec une variable par rôle :

```ini
CONFERENCE_UI_LANGUAGE=fr    # pages hors auditor (défaut actuel : fr)
AUDITOR_UI_LANGUAGE=en       # pages auditor (défaut actuel : en)
```

- Code sur 2 lettres disposant d'un fichier de traduction `public/lang/{code}.json` (actuellement : `fr`, `en`).
- Absentes ou vides : comportement actuel conservé (`fr` hors auditor, `en` pour l'auditor).
- Invalide ou non supportée (ex. `de`) : repli sur `en` + avertissement en log.
- Le paramètre `?lang=` et le sélecteur FR/EN de la navigation priment toujours sur ces valeurs (choix explicite de l'utilisateur).



### Production

#### Préparation

```bash
# Optimiser l'autoloader
composer install --no-dev --optimize-autoloader

# Vérifier la configuration
APP_ENV=production \
php public/index.php
```

#### Déploiement recommandé

- Utiliser **Apache** avec le `.htaccess` fourni
- Configurer les permissions :
  ```bash
  mkdir -p tmp/ logs/
  chown -R www-data:www-data .
  chmod -R 755 .
  chmod -R 775 tmp/ logs/
  chmod 640 tables/tokens.json
  # Répertoires externes (défauts production/staging, cf. .env.example)
  mkdir -p /var/log/ottis /tmp/ottis
  chown -R www-data:www-data /var/log/ottis /tmp/ottis
  ```
- `tables/tokens.json` porte les clés API des traducteurs : `640` uniquement (créé en `775` par défaut si vous passez par `cp` + éditeur) — lisible seulement par le propriétaire et le groupe FPM, jamais par les autres utilisateurs du serveur.
- Activer la rotation des logs — créer `/etc/logrotate.d/ottis` :
  ```
  /var/log/ottis/*.log {
      su www-data www-data
      daily
      rotate 90
      compress
      delaycompress
      missingok
      notifempty
      copytruncate
      dateext
  }
  ```
  - `su www-data www-data` est obligatoire dès que le répertoire des journaux
    est inscriptible par un groupe autre que `root` (déploiement opéré par un
    utilisateur non-root) : sans cette directive, logrotate refuse la rotation
    (« parent directory has insecure permissions »). Adapter le couple
    utilisateur/groupe au propriétaire réel des fichiers `.log`
    (ex. `su mon-utilisateur www-data`).
  - `rotate 90` avec une rotation quotidienne maintient 3 mois de rétention —
    le minimum attendu pour les journaux d'événements de sécurité. Vérifier la
    capacité disque en conséquence, ou centraliser les journaux vers le
    collecteur de l'établissement qui assume la rétention longue.
  - `copytruncate` est indispensable : PHP-FPM garde `fpm-error.log` ouvert
    en permanence ; sans lui, FPM continuerait à écrire dans le fichier renommé.
  - Premier passage immédiat, puis le timer système `logrotate.timer` prend le
    relais chaque nuit à minuit :
    ```bash
    logrotate -f /etc/logrotate.d/ottis
    ```
  - `copytruncate` est aussi indispensable pour `app.log`/`errors.log` :
    Monolog garde ses fichiers ouverts pendant l'exécution, exactement comme
    FPM avec `fpm-error.log`.

- Sortie standard : tous les environnements émettent leurs logs sur la
  sortie standard (`php://stdout`, cf. `config/logging.php`) — collectée par
  le superviseur de processus (docker logs, systemd, ou l'error_log FPM
  avec `catch_workers_output`).
- Fichiers applicatifs : Monolog écrit dans `OTTIS_LOG_DIR` si définie,
  sinon `/var/log/ottis` en production/staging et `logs/` du projet en
  développement.
  - **Production** : `/var/log/ottis/app.log` (niveau WARNING et au-dessus) et
    `/var/log/ottis/errors.log` (ERROR et au-dessus) — c'est là que remontent
    les échecs CAS, les rejets d'upload, les événements de sécurité (CSRF,
    tokens de salle) et les erreurs d'extraction.
  - **Développement** : `logs/dev.log` (DEBUG — traces détaillées upload,
    chat, traduction, routeur) et `logs/dev-errors.log`.
  - Les erreurs PHP natives de FPM (fatales, warnings, deprecated) restent
    dans l'`error_log` du pool : ce n'est pas là que se diagnostique le
    fonctionnement applicatif.
- Mettre en place le nettoyage quotidien des fichiers temporaires — créer
  `/etc/cron.d/ottis` :
  ```cron
  # Nettoyage quotidien des fichiers temporaires OTTIS
  0 4 * * * www-data find /srv/ottis/tmp /tmp/ottis -mindepth 1 -delete
  ```
  - Passage à 4 h du matin, hors heures de cours. Répertoires couverts :
    `/srv/ottis/tmp/` (état des salles : `Link_{roomId}`,
    `LinkQuestions_{roomId}`, `room_alive_*`, `room_token_*` — recréés par les
    heartbeat à la prochaine utilisation) ; `/tmp/ottis/` (présentations
    `pres_*` uploadées, caches de sous-titres et traductions
    `VerylastSub_*`, `PartialSub_*`, `FinalSub_*`, répertoires de travail
    des extractions).
  - Le daemon cron recharge `/etc/cron.d/` automatiquement : aucun restart
    nécessaire après création du fichier.

---


## Structure du projet

```
.
├── .env.example              # Modèle de configuration environnement
├── .htaccess                 # Configuration Apache (racine)
├── ARCHITECTURE.md           # Documentation de l'architecture MVC
├── examples/                 # Exemples de configuration serveur (FPM, VirtualHost)
├── LICENSE                   # Licence Apache 2.0
├── Makefile                 # Tâches de qualité de code
├── composer.json            # Dépendances PHP
├── phpunit.xml              # Configuration PHPUnit
├── phpstan.neon             # Configuration PHPStan
├── tables/                   # Données applicatives (tokens.json des traducteurs)
│
├── config/                  # Configuration applicative
│   ├── cas.php              # Configuration de l'authentification CAS
│   ├── logging.php          # Configuration Monolog
│   ├── routes.php           # Définition des routes MVC
│
├── public/                  # Point d'entrée web
│   ├── .htaccess            # Configuration Apache
│   ├── index.php            # Front Controller MVC
│   ├── js/                 # Code JavaScript
│   │   ├── package.json     # Dépendances JS locales
│   │   ├── vitest.config.js # Configuration Vitest
│   │   ├── lib/             # Bibliothèques JavaScript personnalisées
│   │   │   ├── auditor/     # Module auditeur
│   │   │   ├── chat/        # Module de chat
│   │   │   ├── conference/  # Module de conférence
│   │   │   ├── dom/         # Utilitaires DOM
│   │   │   ├── language/   # Gestion des langues
│   │   │   ├── network/    # Utilitaires réseau
│   │   │   ├── pdf/        # Gestion PDF
│   │   │   ├── state/      # Gestion d'état
│   │   │   └── utils/      # Utilitaires divers
│   │   ├── tests/           # Tests JavaScript
│   │   └── *.js            # Points d'entrée (auditor-init.js, conference-init.js)
│   ├── lang/               # Fichiers de traduction JSON
│   ├── styles/            # Feuilles de style CSS
│
├── src/                    # Code source PHP (PSR-4: App\\)
│   ├── Controller/          # Contrôleurs MVC (BaseController + 9 contrôleurs métier)
│   ├── Core/                # Bootstrap applicatif
│   │   └── Bootstrap.php    # Erreurs -> .env -> session 8h -> CAS -> CSRF
│   ├── Error/               # Gestion des erreurs
│   │   └── ErrorHandler.php
│   ├── Security/            # Sécurité
│   │   ├── CasAuthenticator.php  # Authentification CAS
│   │   └── RoomTokenManager.php  # Tokens par salle
│   ├── Service/             # Services
│   │   └── Router.php, TranslationService.php, NotebookService.php, ... (11 services métier)
│   └── Utils/               # Utilitaires
│       ├── Csrf.php, Logger.php, Sanitizer.php, Validator.php
│       └── PPTXNotesExtractor.php, ... (extracteurs PPTX)
│
├── tests/                   # Tests PHP
│   ├── Integration/         # Tests d'intégration (HealthController)
│   └── Unit/                # Tests unitaires par couche
│       └── Core/ Error/ Security/ Service/ Utils/
│
├── views/                   # Vues MVC
│   ├── auditor/            # Vues auditeur
│   ├── conference/          # Vues conférence
│   ├── errors/              # Pages d'erreur
│   │   ├── 404.php
│   │   ├── 500.php
│   │   └── maintenance.php
│   ├── extract/             # Vues extraction
│   ├── home/                # Vues accueil
│   ├── layouts/            # Layouts
│   │   └── default.php
│   ├── pages/               # Vues de pages
│   ├── partials/            # Partials
│   ├── remote/              # Vues distantes
│   └── upload/              # Vues upload
│
├── scripts/                 # Scripts shell
├── tools/                   # Outils de développement
├── tmp/                    # État des salles (tokens, transcriptions, chat)
└── logs/                   # Logs applicatifs (développement)
```

---

## Architecture

Le projet suit une **architecture MVC (Modèle-Vue-Contrôleur)** : point d'entrée unique (`public/index.php`), routeur (`config/routes.php`), contrôleurs et services PSR-4 (`src/`), vues (`views/`), initialisés par `src/Core/Bootstrap.php` (erreurs, `.env`, session 8 h, CAS, CSRF).

Flux d'une requête :

```
HTTP Request -> Apache .htaccess -> public/index.php -> Router::match() -> Controller::action() -> Response (HTML, JSON, redirect)
```

Le détail — structure des dossiers, composants clés, création d'une page, bonnes pratiques — est documenté dans [ARCHITECTURE.md](ARCHITECTURE.md).

### Flux des sous-titres en direct

```
Conference (dictée)                          Auditor (sous-titres)
----------------------                       ----------------------
Web Speech API (partiels 2-5x/s)
  |  EcrirePartial
  v
POST /extract/transcription-sub
  |  ExtractController::transcriptionSub
  v
/tmp/ottis/VerylastSub_{roomId}  <---------- POST /text/read-last-sub (poll 300 ms)
   (dernière ligne = partiel courant)            TextController::readLastSub
   (déjà traduit dans la langue des              (lecture depuis la fin, room token)
    sous-titres de la conférence)                |
                                                 |  langue auditor != langue des sous-titres ?
                                                 v
                                                POST /text/translate (throttle 1/5 par phrase)
                                                 v
                                               #fixed-title / #titre
```

Points clés :

- Le partiel n'écrit que dans les zones sous-titres transitoires (`#fixed-title`, `#titre`) : le notebook et l'output de la vue Transcription restent alimentés uniquement par les lignes finalisées.
- Les lignes finalisées empruntent un chemin distinct : `/text/save` -> `tmp/Link_{roomId}`, lues par le poll `/text/read` (2 s) ; elles remplacent le partiel à la fin de chaque phrase.
- Les fichiers ne sont pas tous au même endroit : `VerylastSub_{roomId}`, `PartialSub_{roomId}_{lang}` et `FinalSub_{roomId}_{lang}` vivent dans `/tmp/ottis/` (résolu par `App\Utils\Paths`, purgé au redémarrage), `Link_{roomId}` dans `tmp/` du projet (état de salle, survit au redémarrage). Toute nouvelle lecture/écriture éphémère doit passer par `App\Utils\Paths`.
- Cache de traduction par langue (`/tmp/ottis/`, partagé entre tous les clients d'une même langue) : `PartialSub_{roomId}_{lang}` conserve le partiel courant traduit (clé = empreinte md5 du texte source), `FinalSub_{roomId}_{lang}` accumule les lignes finalisées traduites (`lineid;texte` pour l'auditeur qui traduit, `C;texte` pour la conférence). `readTranscriptSub` rejoue cet historique à un auditor arrivant en cours de séance. Les fichiers `Translated_{roomId}` et `Verylast_{roomId}` sont retirés.
- Côté auditor, la traduction utilise deux files indépendantes (`lib/auditor/translation.js`) : la file **directe** traite immédiatement les nouvelles lignes de la séance, la file de **rejeu** traduit l'historique en arrière-plan (ouverture d'un auditor, changement de langue) — les sous-titres en direct ne sont jamais bloqués par la traduction de la globalité de la transcription.
- Le rejeu n'écrit dans la zone de sous-titres que son dernier message (règle « seul le dernier message »), et un rejeu en retard ne peut pas écraser un message plus récent déjà affiché (marqueur `auditorLastSubtitleLineId`).
- Arbitrage « un seul écrivain » (`outputHistoryFilled`) : l'historique de la transcription est écrit soit par le bulk serveur (`readTranscriptSub`), soit par le rejeu client, jamais par les deux (pas de transcription en double).

---

## Licence

Ce projet est distribué sous la licence **Apache 2.0**.

- **Fichier** : [LICENSE](LICENSE)
- **Résumé** : Vous pouvez utiliser, modifier et distribuer ce logiciel selon les termes de la licence Apache 2.0.
- **Auteurs OMIST** : Jérémie BOURDON, Jeanne DIONISI (Nantes Université)
- **Auteurs OTTIS** : Thibaut AURIACOMBE (Nantes Université)

---

## Usage de l'intelligence artificielle

Le développement de ce projet a été assisté par des outils d'intelligence
artificielle générative (agent de programmation IA), sous la supervision et la
responsabilité pleine de l'équipe de développement.

### Périmètre d'usage

- Rédaction et remaniement de code PHP et JavaScript
- Rédaction de la documentation technique (README, ARCHITECTURE)
- Écriture de tests unitaires et d'intégration
- Analyse statique, correction de bugs et revue de code assistée

### Cadre et garanties

- Tout code généré ou modifié par l'IA a été relu et validé par un membre de
  l'équipe avant intégration
- Les comportements sont vérifiés à la suite de tests (`make test`) et
  d'analyse statique (`make check`)
- L'IA n'a jamais eu accès à des secrets : les tokens API et mots de passe
  restent hors du dépôt
- Les choix d'architecture et les décisions fonctionnelles relèvent de
  l'équipe ; l'IA est un outil d'assistance, pas un auteur

---

## Contribution

### Comment contribuer

1. **Forker le dépôt**
2. **Créer une branche** : `git checkout -b feature/ma-fonctionnalite`
3. **Respecter les standards** :
   - Code PHP : PSR-12
   - Code JavaScript : ESLint (Airbnb)
   - Commits : Conventions Angular (`feat:`, `fix:`, `docs:`, etc.)
4. **Exécuter les tests** : `make test`
5. **Soumettre une Pull Request**

### Outils de qualité

| Commande | Rôle |
|----------|------|
| `make check` | Vérifier la qualité du code (PHP + JS) |
| `make fix` | Corriger automatiquement (PHP + JS) |
| `make check-php` | PHPStan (niveau 6) + PHP-CS-Fixer (PSR-12) + PHPUnit |
| `make check-js` | ESLint |
| `make test` | Tests PHP + JavaScript |

Commandes directes utiles :

```bash
vendor/bin/phpstan analyse                     # analyse statique complète
vendor/bin/php-cs-fixer fix --dry-run --diff  # vérifier le style sans modifier
vendor/bin/php-cs-fixer fix path/to/file.php   # corriger un fichier
vendor/bin/phpstan analyse path/to/file.php   # analyser un fichier
```

`make help` liste toutes les cibles disponibles.

### Bonnes pratiques

- **PHP** : Utiliser les classes du namespace `App\`
- **Contrôleurs** : Étendre `BaseController`
- **Vues** : Utiliser `$this->escape()` pour les sorties utilisateur
- **Validation** : Valider les entrées via `App\Utils\Validator`
- **Routes** : Définir dans `config/routes.php`
- **Production** : HTTPS obligatoire
- **Tests** : Couvrir les nouvelles fonctionnalités

### Rapport de bugs

1. Vérifier les [issues existants](https://github.com/EsupPortail/esup-ottis/issues)
2. Créer un nouvel issue avec :
   - Étapes pour reproduire
   - Comportement attendu
   - Comportement réel
   - Version de PHP et du navigateur

---

## Support

Pour des questions sur :
- **L'architecture MVC** : Consulter [ARCHITECTURE.md](ARCHITECTURE.md)
- **Les dépendances** : Consulter ce README
- **Le développement** : Contacter l'équipe du projet

---

## Statistiques du projet

| Métrique | Valeur |
|----------|--------|
| Version | 1.1.3 |
| Langues supportées | 100+ |
| Contrôleurs | 9 |
| Services | 11 |
| Tests unitaires PHP | 119 tests (14 fichiers) |
| Tests JavaScript | 20 fichiers |
| Dépendances PHP | 4 (production) + 3 (dev) |
| Dépendances JS | 13 (dev) + 2 (tests) |


