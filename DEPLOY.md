# Deploying to Coolify

The app runs as **one container** built from the `Dockerfile`:

- **nginx** on port 80 serves the Laravel app (PHP-FPM).
- **Laravel Reverb** runs inside the same container on `127.0.0.1:8080`. nginx proxies `/app` (websockets) and `/apps` (Reverb's HTTP API) to it, so websockets use the app's own domain and HTTPS certificate. You don't need a second domain, port, or Coolify proxy rule.
- **supervisord** keeps nginx, PHP-FPM and Reverb running.
- **No queue worker or scheduler** is needed: game updates broadcast immediately (`ShouldBroadcastNow`) and nothing is scheduled.
- On every start, the entrypoint waits for MySQL, runs `php artisan migrate --force`, then caches config and routes.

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

HOST_PASSWORD=<password for the /host control panel>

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

`APP_URL` must match the domain exactly, including `https://`. The websocket address browsers use (`wss://<domain>/app/<key>`) is derived from it.

## 4. Deploy and check

1. Click **Deploy**. The first build takes a few minutes.
2. Open `https://<domain>/display`. It should show the event name and a QR code. In the browser console, `Echo.connector.pusher.connection.state` should be `"connected"`.
3. Open `https://<domain>/host`, sign in with `HOST_PASSWORD`, and add a player. The display updates within a second.

If the display only refreshes every 30 seconds (its polling fallback), the websocket isn't connecting. Check that `APP_URL` is right and look at the app's logs for Reverb errors.

## Running the party

| Who | Where |
| --- | --- |
| Host (phone or laptop) | `/host` |
| Guests (scan the QR code) | `/join` |
| TV fallback (any browser) | `/display` |
| Apple TV | the tvOS app (below) |

1. Before guests arrive: open `/host`, rename the event, and add anyone who won't scan in.
2. Guests scan the QR code (on the TV or in the host panel), enter their name, and keep the page open. It shows their number and how many turns until theirs.
3. Press **Draw random numbers**. Change any number by hand if needed; the player who had that number swaps with them. Then press **Start the game**. Anyone who joins later takes the next number.
4. Each turn: type the gift's name and press **Opened it**, or press **Steal for …** on a gift. The victim of a steal is up next. Gifts lock after 3 steals, and nobody can steal straight back the gift just taken from them.
5. When the last gift is opened, player #1 gets the final swap: press **Swap** on any unlocked gift, or **Keep their gift and finish**.
6. **Undo last action** reverts the last action, as many times as you need. Everything is in the action log.

To start over for a new party, empty the tables: `php artisan migrate:fresh --force` in the container's terminal in Coolify.

## The Apple TV app

The app is in `tvos/`, a SwiftUI project for tvOS 17+ with no dependencies.

1. Open `tvos/WhiteElephantTV.xcodeproj` in Xcode.
2. Under **Signing & Capabilities**, choose your team. Change the bundle ID (`com.vmitchell85.WhiteElephantTV`) if Xcode asks.
3. The `SERVER_URL` build setting defaults to `https://we.krakero.dev`. Change it if the domain changes, or change it on the TV.
4. Pair the Apple TV with Xcode (**Window → Devices and Simulators**; on the TV, **Settings → Remotes and Devices → Remote App and Devices**). Then choose it as the run destination and press Run.

On the TV, press **Play/Pause** on the remote to change the server address. The app listens to Reverb on the same `wss://<domain>/app/...` address as the web display, and reloads `/api/state` every 30 seconds as a fallback.

If you can't install the app in time, open `https://<domain>/display` in any browser on the TV (or AirPlay a laptop's browser). It has the same layout.

## Local development

```sh
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
# Point DB_* at a local MySQL, fill in REVERB_APP_KEY/SECRET and HOST_PASSWORD, and set
# REVERB_PUBLIC_PORT=8080 (Reverb isn't behind APP_URL's port locally).
php artisan migrate
php artisan serve        # http://localhost:8000
php artisan reverb:start # ws://localhost:8080
php artisan test
```
