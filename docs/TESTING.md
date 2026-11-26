# Guide de Tests Locaux & End-to-End (Docker + Chrome DevTools)

Ce document décrit l'environnement réel utilisé pour tester **FolderCast** dans une instance Nextcloud complète (Nextcloud 32 + MariaDB) et via le navigateur (Chrome DevTools / agent navigateur).

---

## 1. Historique retrouvé de l'environnement de dev

Lors des tests initiaux, l'environnement reposait sur :
* Un projet Docker Compose nommé `foldercast` (services `app` et `db`, volumes persistants `foldercast_nextcloud` et `foldercast_db`, Nextcloud `32.0.2` + MariaDB).
* Le montage direct du dépôt dans `/var/www/html/custom_apps/foldercast`.
* La procédure de réinitialisation rapide dans [reset_environment.md](file://../.agent/workflows/reset_environment.md) (`docker compose restart app`, `occ maintenance:repair`, `npm run build`).

Cet environnement est désormais versionné dans [docker-compose.dev.yml](file://../docker-compose.dev.yml) (exclu du paquet App Store par le `Makefile`).

---

## 2. Démarrer Nextcloud 32 en local

### Prérequis
* Docker + Docker Compose v2
* Dépendances PHP & JS compilées :
  ```bash
  composer install --no-dev -o --no-scripts
  npm ci --legacy-peer-deps && npm run build
  ```

### Lancer les conteneurs
```bash
make dev-up
```
Nextcloud est accessible sur **`http://localhost:8080`** (utilisateur par défaut si nouvelle base : `admin` / `adminpassword`).

### Commandes `occ` utiles
```bash
# Activer l'app et appliquer les migrations DB
make dev-occ ARGS="app:enable foldercast"

# Vérifier le statut des migrations et de l'app
make dev-occ ARGS="app:list | grep foldercast"
make dev-occ ARGS="migrations:status foldercast"

# Réparer / rafraîchir les caches JS/CSS Nextcloud
make dev-repair

# Redémarrer Apache (nécessaire pour vider OPcache PHP après modification de appinfo/routes.php)
docker compose -f docker-compose.dev.yml restart app

# Exécuter manuellement le cron Nextcloud (pour tester CleanupOldEpisodes)
make dev-occ ARGS="background-job:execute 'OCA\FolderCast\BackgroundJob\CleanupOldEpisodes'"

# Inspecter les logs Nextcloud
make dev-occ ARGS="log:tail --lines=30"
```

### Arrêter / réinitialiser
```bash
# Arrêter les conteneurs (conserve les volumes)
make dev-down

# Réinitialisation complète (supprime DB et fichiers Nextcloud de test)
docker compose -f docker-compose.dev.yml down -v
```

---

## 3. Plan de tests réels (Navigateur / Chrome DevTools + CLI)

### A. Vérification navigateur (UI & Console / Réseau)
Avec un navigateur ou un agent équipé de Chrome DevTools (`browser` subagent / Chrome DevTools MCP) :
1. Ouvrir `http://localhost:8080` et se connecter.
2. **App Fichiers** (`/apps/files/`) :
   * Vérifier dans l'onglet **Network** que `foldercast-files.mjs` est chargé (~40 Ko, statut `200`, type MIME JS) sans erreur **Console** ni violation CSP.
   * Créer ou ouvrir un dossier contenant un fichier audio (ex. `tests/fixtures/episode.mp3`).
   * Ouvrir le menu contextuel (`...`) du dossier → cliquer sur **Turn into Podcast** / **Transformer en podcast**.
   * Vérifier l'appel `POST /apps/foldercast/api/feeds` (`200`) et la notification toast avec l'URL RSS absolue.
   * Ajouter ensuite un nouveau fichier audio dans le dossier puis vérifier que le flux RSS reflète l'ajout (invalidation via ETag du dossier).
3. **Dashboard FolderCast** (`/apps/foldercast/`) :
   * Vérifier le chargement de `foldercast-main.mjs` et `foldercast-style.css` (`200`), sans erreur Console.
   * Tester **Create New Podcast** (création dans `/Podcasts/<Nom>`).
   * Tester **Choose Existing Folder** (`FilePicker` Nextcloud → `POST` avec `folderPath`).
   * Tester **Edit** : modifier titre, description, auteur, langue (`fr`/`en`), tri, inclusion sous-dossiers, uploader un logo (`POST /logo`), puis le supprimer (`DELETE /logo`).
   * Tester **Regenerate URL** (`POST /rotate-token`) et vérifier que l'ancien token retourne `404` et le nouveau `200`.
   * Tester **Delete** (`DELETE /api/feeds/{id}`) et vérifier que les fichiers sur disque ne sont **pas** supprimés.

### B. Vérification HTTP / Lecteurs Podcast (`curl`)
Remplacer `<TOKEN>` et `<FILE_ID>` par les valeurs du flux :
```bash
# 1. Flux RSS (GET et HEAD)
curl -i "http://localhost:8080/index.php/apps/foldercast/feed/<TOKEN>"
curl -I "http://localhost:8080/index.php/apps/foldercast/feed/<TOKEN>"

# 2. Cache conditionnel ETag (doit retourner 304 Not Modified)
ETAG=$(curl -sI "http://localhost:8080/index.php/apps/foldercast/feed/<TOKEN>" | awk -F': ' '/^etag:/i {print $2}' | tr -d '\r')
curl -i -H "If-None-Match: $ETAG" "http://localhost:8080/index.php/apps/foldercast/feed/<TOKEN>"

# 3. Streaming Byte-Range (doit retourner 206 Partial Content et exactement 1024 octets)
curl -i -H "Range: bytes=0-1023" -o /tmp/chunk.bin \
  "http://localhost:8080/index.php/apps/foldercast/feed/<TOKEN>/audio/<FILE_ID>"
wc -c /tmp/chunk.bin

# 4. Requête HEAD sur l'audio (doit retourner 206 sans corps)
curl -I -H "Range: bytes=0-1023" \
  "http://localhost:8080/index.php/apps/foldercast/feed/<TOKEN>/audio/<FILE_ID>"

# 5. Vérifier que les fichiers techniques sont bloqués
curl -I "http://localhost:8080/index.php/apps/foldercast/feed/<TOKEN>/logo"
```
