# Deploying to Coolify

The app runs as **one container** built from the `Dockerfile`:

- **nginx** on port 80 serves the Laravel app (PHP-FPM).
- **Laravel Reverb** runs inside the same container on `127.0.0.1:8080`. nginx proxies `/app` (websockets) and `/apps` (Reverb's HTTP API) to it, so websockets use the app's own domain and HTTPS certificate. You don't need a second domain, port, or Coolify proxy rule.
- **supervisord** keeps nginx, PHP-FPM and Reverb running.
- **No queue worker or scheduler** is needed: game updates broadcast immediately (`ShouldBroadcastNow`) and nothing is scheduled.
- On every start, the entrypoint checks `APP_KEY` (the container exits with a clear error if Laravel can't use it), caches config and routes, and starts everything. Migrations run in the background (`docker/migrate.sh`), retrying every 5 seconds until MySQL accepts them, so the site and health check come up within seconds even if the database is slow to start.

Every link (the QR code, the join page, and the websocket address sent to browsers and the TV app) comes from `APP_URL`. Changing the domain later only means changing `APP_URL` and redeploying.

## 1. Create the MySQL database

1. In your Coolify project, choose **+ New → Database → MySQL**.
2. Start it, then open it and copy the **internal** connection details: host (the container name, such as `mysql-abc123`), database, username, and password. Don't make it public.

## 2. Create the app

1. **+ New → Application → Private Repository (with GitHub App)** or **Public Repository**, pointing at `vmitchell85/white-elephant`, branch `main`.
2. **Build Pack: Dockerfile**. Leave the Dockerfile location as `/Dockerfile`.
3. **Ports Exposes: `80`**.
4. **Domains**: `https://we.krakero.dev`. Coolify's proxy issues the certificate. Point the DNS record for `we.krakero.dev` at the Coolify server first.
5. **Health check** (optional): path `/up`, port 80. The image also has its own Docker `HEALTHCHECK`.

## 3. Environment variables

Add these under **Environment Variables**. Replace values in `<>`.

```env copy Copy Environment Variables
APP_NAME="White Elephant"
APP_ENV=production
APP_DEBUG=false
APP_KEY=<run: echo "base64:$(openssl rand -base64 32)">
APP_URL=https://we.krakero.dev

DB_CONNECTION=mysql
DB_HOST=<internal MySQL host from step 1>
DB_PORT=3306
DB_DATABASE=<database>
DB_USERNAME=<username>
DB_PASSWORD=<password>

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr

BROADCAST_CONNECTION=reverb
REVERB_APP_ID=white-elephant
REVERB_APP_KEY=<run: openssl rand -hex 16>
REVERB_APP_SECRET=<run: openssl rand -hex 32>
# Where Laravel itself reaches Reverb, inside the container. Leave as is.
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http
```

`APP_KEY` must be available at runtime: in Coolify, don't mark it as a build-only variable. Generate it on your own computer and paste the whole output, including `base64:`.

`APP_URL` must match the domain exactly, including `https://`. The websocket address browsers use (`wss://we.krakero.dev/app/<key>`) is derived from it.

## 4. Deploy and check

1. Click **Deploy**. The first build takes a few minutes.
2. Open `https://we.krakero.dev` and create a game. You land on its host panel, which shows the join code. Deploying this version deletes any games from before multi-game support.
3. Open **TV display** from the host panel. It should show the event name and a QR code. In the browser console, `Echo.connector.pusher.connection.state` should be `"connected"`.
4. Add a player in the host panel. The display updates within a second.

If the display only refreshes every 30 seconds (its polling fallback), the websocket isn't connecting. See the Reverb section below.

## Laravel Reverb (live updates)

**You don't start Reverb yourself, and it doesn't need its own Coolify resource.** The container's supervisord runs `php artisan reverb:start --host=127.0.0.1 --port=8080` next to nginx and PHP-FPM, and restarts it if it crashes (see `docker/supervisord.conf`). Coolify only needs port 80.

How the pieces connect:

```text
Browser / Apple TV ──wss://we.krakero.dev/app/<REVERB_APP_KEY>──▶ Coolify proxy (TLS)
    ──▶ nginx :80 ──/app, /apps──▶ Reverb 127.0.0.1:8080
Laravel (a host action) ──http://127.0.0.1:8080/apps/...──▶ Reverb ──▶ every connected screen
```

What it needs:

- The `REVERB_*` variables from step 3. `REVERB_APP_KEY` and `REVERB_APP_SECRET` can be any random strings, but they must stay the same between deploys, or screens that are already open lose their connection until they reload.
- `BROADCAST_CONNECTION=reverb`.
- `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8080`, `REVERB_SCHEME=http`. These tell Laravel where to *send* events inside the container. They are not the public address.
- The public address that browsers and the TV use is worked out from `APP_URL` (`wss://we.krakero.dev:443/app/<key>`). Set `REVERB_PUBLIC_HOST`/`PORT`/`SCHEME` only if Reverb ever moves to a different host.

You do **not** need to expose port 8080, add a second domain, or add custom Traefik/Caddy labels: Coolify's proxy passes websocket upgrades through to port 80 automatically, and nginx forwards them to Reverb.

### Checking that Reverb is working

1. In Coolify, open the app's **Logs**. After a deploy you should see `INFO  Starting server on 127.0.0.1:8080` from Reverb, and no repeated `exited: reverb` lines.
2. From your own computer, open a websocket handshake through the whole chain (Coolify proxy → nginx → Reverb):
   ```sh
   curl --http1.1 -s -i -m3 -H 'Connection: Upgrade' -H 'Upgrade: websocket' \
     -H 'Sec-WebSocket-Version: 13' -H 'Sec-WebSocket-Key: dGhlIHNhbXBsZSBub25jZQ==' \
     "https://we.krakero.dev/app/<REVERB_APP_KEY>?protocol=7" | head -1
   ```
   Replace `<REVERB_APP_KEY>` with your key. Keep `--http1.1`: over HTTP/2 curl drops the upgrade headers, and Reverb answers a plain request with `500 Internal server error.` (which does at least prove the request reached Reverb).

   `HTTP/1.1 101 Switching Protocols` means Reverb is reachable. A Laravel 404 page means nginx isn't forwarding `/app`; a `502` means Reverb isn't running.
3. Open a game's display (`/g/{code}/display`), then in the browser console run `Echo.connector.pusher.connection.state`. It should be `"connected"`. Add a player in that game's host panel; the display should change within a second. Each game broadcasts on its own `game.{code}` channel.

### Troubleshooting

| Symptom | Likely cause |
| --- | --- |
| Display updates only every 30 seconds; console shows `wss://… failed` | `APP_URL` doesn't match the real domain (check `https://`), or the browser has an old page: reload it. |
| Logs show `Failed to listen on "tcp://127.0.0.1:8080": Address in use` | Something else in the container uses port 8080. Redeploy; if it continues, check you didn't add a second Reverb process or start command. |
| Host actions are slow or error with `cURL error 7` / connection refused to `127.0.0.1:8080` | Reverb isn't running. Check the logs for why it exited (often a missing `REVERB_APP_KEY`/`SECRET`). Actions still save; screens catch up on their 30-second refresh. |
| Container exits right away with `APP_KEY is not usable` | The key is missing at runtime or has the wrong length. Regenerate it with `echo "base64:$(openssl rand -base64 32)"`. |
| Site is up but pages return 500; logs repeat `Migrations failed` or `SQLSTATE[HY000] [2002]` | The app can't reach MySQL. Use the database's internal host from step 1 and check that both resources are on the same Coolify server and network. |
| Works on the laptop, not on the Apple TV | The TV app's server address or game code is wrong. Press **Play/Pause** on the remote and enter `https://we.krakero.dev` and the code from the host panel. |
| A host lost their host link | Run `php artisan games:host-links` in the container's terminal. It lists every game's code and host link. |

## Running the party

| Who | Where |
| --- | --- |
| Host (phone or laptop) | the homepage to create the game, then its host link |
| Guests (scan the QR code, or type the code on the homepage) | `/g/{code}` |
| TV fallback (any browser) | `/g/{code}/display` |
| Apple TV | the tvOS app (below) |

1. Before guests arrive: create the game on the homepage and bookmark the host link it shows (anyone with that link can run the game, so share it only with co-hosts). Add anyone who won't scan in.
2. Guests scan the QR code (on the TV or in the host panel), enter their name, and keep the page open. It shows their number and how many turns until theirs.
3. Press **Draw random numbers**. Change any number by hand if needed; the player who had that number swaps with them. Then press **Start the game**. Anyone who joins later takes the next number.
4. Each turn: type the gift's name and press **Opened it**, or press **Steal for …** on a gift. The victim of a steal is up next. Gifts lock after 3 steals, and nobody can steal straight back the gift just taken from them.
5. When the last gift is opened, player #1 gets the final swap: press **Swap** on any unlocked gift, or **Keep their gift and finish**.
6. **Undo last action** reverts the last action, as many times as you need. Everything is in the action log.

For a new party, create a new game on the homepage. Games are deleted 7 days after they were created, the next time someone creates a game.

## The Apple TV app

The app is in `tvos/`, a SwiftUI project for tvOS 17+ with no dependencies.

1. Open `tvos/WhiteElephantTV.xcodeproj` in Xcode.
2. Under **Signing & Capabilities**, choose your team. Change the bundle ID (`com.vmitchell85.WhiteElephantTV`) if Xcode asks.
3. The `SERVER_URL` build setting defaults to `https://we.krakero.dev`. Change it if the domain changes, or change it on the TV.
4. Pair the Apple TV with Xcode (**Window → Devices and Simulators**; on the TV, **Settings → Remotes and Devices → Remote App and Devices**). Then choose it as the run destination and press Run.

On first launch, enter the game code from the host panel. Press **Play/Pause** on the remote to change the server address or switch to another game. The app listens to Reverb on the same `wss://we.krakero.dev/app/...` address as the web display, and reloads `/g/{code}/api/state` every 30 seconds as a fallback.

If you can't install the app in time, open the game's TV display (`https://we.krakero.dev/g/{code}/display`) in any browser on the TV (or AirPlay a laptop's browser). It has the same layout.

## Local development

```sh
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
# Point DB_* at a local MySQL, fill in REVERB_APP_KEY/SECRET, and set
# REVERB_PUBLIC_PORT=8080 (Reverb isn't behind APP_URL's port locally).
php artisan migrate
php artisan db:seed --class=HalfwaySeeder   # optional: a half-played game; prints its host link
php artisan serve        # http://localhost:8000
php artisan reverb:start # ws://localhost:8080
php artisan test
```
