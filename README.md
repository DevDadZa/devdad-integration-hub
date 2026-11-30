# DevDad Integration Hub

[![Tests](https://github.com/DevDadZa/devdad-integration-hub/actions/workflows/tests.yml/badge.svg)](https://github.com/DevDadZa/devdad-integration-hub/actions/workflows/tests.yml) ![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4) ![Shield](https://img.shields.io/badge/auth-CodeIgniter_Shield-31593d)

**A complete CodeIgniter 4 starter with Shield login and setup screens for OpenAI, WATI, Telegram and QR-linked WhatsApp.**

By [Alwyn C. Joubert · DevDad](https://devdad.co.za) · [LinkedIn](https://www.linkedin.com/in/acjoubert/)

[Project overview on DevDadZA](https://devdad.co.za/projects/devdad-integration-hub/)

All integrations start **disabled**. Administrators enter credentials, approve recipients and choose
when to run a test. Saving settings does not contact a provider. This is a single-organization
administration starter, not a multi-tenant SaaS product.

| Component | Included |
| --- | --- |
| Shield | Session login, administrator/user groups, CSRF, login rate limiting; public signup and magic links disabled |
| OpenAI | Encrypted API key, model selection and an explicit Responses API test |
| WATI | Host/token/channel settings, recipient allowlist and an approved-template test |
| WhatsApp QR | Private bridge settings, recipient approval, protected QR linking, status and logout |
| Telegram | BotFather token, chat/phone approval, contact verification, webhook setup, health alerts and selected log forwarding |
| Dashboard | Configuration status and an audit trail without credentials or message content |
| Database | Plain SQLite and MySQL/MariaDB SQL setup; no application migrations |

“Enabled” describes saved configuration, not live provider health. WATI's local check does not
authenticate its token. WhatsApp QR is an unofficial WhatsApp Web integration; protocol changes
and account restrictions are possible. Start with a test number.

## Requirements

PHP **8.2–8.4**, Composer 2, and curl, intl, mbstring, openssl, fileinfo and sqlite3 extensions.
Use MySQLi for MySQL/MariaDB. WhatsApp additionally needs **Node.js 24 LTS** on a host that supports
a persistent Node process. Ordinary PHP-only shared hosting cannot run that bridge.

Composer installs all four DevDad packages from their public GitHub repositories. The application
lockfile pins the tested commits. Dependencies and DevDad packages retain their respective licenses.

## Quick start

Clone into a private directory outside your public web folder:

```sh
git clone https://github.com/DevDadZa/devdad-integration-hub.git
cd devdad-integration-hub
```

Then run:

```sh
composer install
php spark hub:init
php spark hub:admin
php spark serve --host localhost --port 8080
```

Open **http://localhost:8080/login** and use the administrator you just created.

- `hub:init` creates a private `.env` with a random encryption key, then initializes a **new empty
  SQLite database** from `sql/sqlite.sql`. Existing schemas and `.env` files are not overwritten.
- `hub:admin` asks for email and a 12+ character password. There are no default accounts/passwords.
  It uses standard CI4 CLI prompts; use a private terminal where input may be visible.
- If an existing `.env` has no key, run `php spark key:generate` before initializing.
- Verify `php -v` on Wamp: Composer/Spark need PHP 8.2+ on your terminal PATH.
- The built-in server is for development. Deploy Apache/Nginx with **only `public/` as document root**.

## MySQL 8 / MariaDB

Create a new empty application database and import [`sql/mysql.sql`](sql/mysql.sql) using your
database tool. Set the private `.env` values below, then create an administrator:

```dotenv
database.default.DBDriver = MySQLi
database.default.hostname = localhost
database.default.port = 3306
database.default.database = devdad_hub
database.default.username = YOUR_APPLICATION_USER
database.default.password = 'YOUR_DATABASE_PASSWORD'
database.default.DBPrefix = ''
```

Use a dedicated database user. The SQL uses InnoDB/utf8mb4 and matches Shield **1.5.0** and Settings
**2.4.0**. `hub:init` never imports MySQL SQL automatically. Do not import this initial schema into
an existing database. No `migrate` command is required. The local suite tests SQLite; verify the
MySQL import on your target server before deployment.

## Credential inputs and storage

Open **Connections → provider → Connection settings**. Enter credentials, approved recipients and
the switches you need. Blank secret fields preserve saved credentials; **Remove saved secret**
explicitly clears them. Disable an integration when clearing required credentials.

Provider settings are authenticated-encrypted with CI4's OpenSSL encrypter in
`writable/private/integrations.vault`. The encryption key stays in `.env`. Secret values never
appear back in HTML. `.env`, vaults, databases, sessions, logs and Telegram state are ignored by Git.

Protect filesystem access and backups: possession of both the vault and key permits decryption.
Do not regenerate the encryption key after saving credentials without planning recovery/re-encryption.
Restart long-running PHP workers after settings changes. Keep `.env`, `vendor/` and `writable/`
outside the web document root. Debug toolbar/input collection is disabled on this starter.

## OpenAI

Create an OpenAI API project/key, enter it in Setup and choose a model your project can access
(default: `gpt-4.1-mini`). Enable and save. Review the small test prompt, confirm the provider action
and click **Run paid API test**. This sends your prompt to OpenAI and may incur API charges.
Do not include private data. Output is escaped plain text; no request runs just by opening Setup.

The [ci4-openai package](https://github.com/DevDadZa/ci4-openai) also supports summaries and structured extraction in your own application code.

## WATI

Copy the API host, raw token and channel from WATI API Docs. Use an HTTPS host ending in `.wati.io`,
without tenant/API paths, and leave `Bearer ` out of the token. Add approved recipients using
international digits, without `+` or spaces. Set an approved **test template with no dynamic parameters**.

Enable/save. The local check validates saved configuration only. Select **Send a real test template**,
enter an approved recipient and confirm the action for a real request. The template content is
controlled in WATI; provider charges may apply. Check the recipient's device to verify delivery.

Use [ci4-wati](https://github.com/DevDadZa/ci4-wati) for dynamic parameters and conversation replies.
This starter does not expose an unauthenticated inbound WATI business callback.

## WhatsApp QR linking

Run a separate persistent Node bridge. Source is installed at `vendor/devdadza/ci4-whatsapp/bridge`.
For deployment, copy/deploy it into a private service directory so Composer deployments cannot
remove its runtime. From that bridge directory run `npm ci --ignore-scripts`, copy `.env.example`
to `.env`, and generate a random API key:

```sh
node -e "console.log(require('node:crypto').randomBytes(32).toString('hex'))"
```

Configure the bridge, using private paths and your approved test recipient:

```dotenv
BRIDGE_HOST=127.0.0.1
BRIDGE_PORT=8787
BRIDGE_API_KEY=YOUR_GENERATED_RANDOM_KEY
AUTH_DIR=C:/private/devdad-whatsapp-auth
ALLOWED_NUMBERS=27821234567
WEBHOOK_URL=
WEBHOOK_SECRET=
```

Run `npm start`. In Hub Setup, enter `http://127.0.0.1:8787`, the matching key and matching recipients.
Enable/save, then open the **QR linking page**:

1. Click **Start linking**, then refresh until the QR appears.
2. Android: WhatsApp → **⋮ → Linked devices → Link a device**.
3. iPhone: WhatsApp → **Settings → Linked Devices → Link a Device**.
4. Scan, then refresh until status is **connected**. A brief reconnect is expected.
5. Send a test to an approved number and confirm arrival.

Keep QR codes and auth sessions private. Both allowlists must permit a recipient. Keep the API
on loopback, never expose port 8787 publicly, and run one bridge process per auth directory.
Use a service manager for deployment. Disconnect here or unlink the device from your phone.

Optional incoming text: set the bridge's public HTTPS `WEBHOOK_URL` to this application's
`/webhooks/whatsapp`, generate a separate `WEBHOOK_SECRET` and save that same secret in Hub Setup.
The callback verifies HMAC/approved senders and acknowledges `handled:false`; no message bodies
or business effects are stored. Add durable event-ID deduplication before adding side effects.
Delivery is best effort without a durable queue/retries.

See [ci4-whatsapp](https://github.com/DevDadZa/ci4-whatsapp) for Docker and recovery details.
Its Docker setup is supplied but has not been locally exercised. Real phone pairing/delivery
must be checked with your test account.

## Telegram, BotFather and verified recipients

1. Open **@BotFather**, run `/newbot`, then enter the token in Hub Setup.
2. Start a chat with your bot. Add approved chat IDs (negative IDs may identify groups).
3. Enable/save and use **Verify bot token**. This calls `getMe`; it does not send a message.
4. Use **Send a real test message** only for an approved chat that can receive bot messages.

For contact verification, set an independent random webhook secret of 32–256 letters/digits/
underscores/hyphens, approve phone numbers beginning with `+`, and enable **Allow contact verification**.
Optional user IDs further restrict enrollment. Configure this application's public HTTPS base URL,
then click **Register Telegram webhook**. This replaces the bot's existing callback with `/webhooks/telegram`.

Users send `/start` and share their own contact using the bot's button. Ownership, phone allowlist
and expiry are checked. Forwarded contacts do not establish ownership. The starter's test UI accepts
explicit approved chat IDs; your own app can also use the package's verified-phone authorization.

### Health alerts

Approve alert chat IDs (also include them in approved chat IDs), enable **Send health alerts** and
optionally **Check the database**. Schedule every minute with Task Scheduler or cron:

```sh
php /path/to/devdad-integration-hub/spark telegram:health
```

Saving the switch does not install a scheduler. Checks report failures/recovery with cooldowns.
A dead host cannot send its own alert; use external monitoring for complete outages.

### Selected log forwarding

Enable **Forward selected log levels** and select exactly which levels to send. The app logger
accepts all levels; the Telegram handler applies the saved selection. Local file logs remain enabled.
Configured provider secrets are added to best-effort redaction, which cannot guarantee removal of
all private data. Do not log credentials or sensitive payloads. Forwarding is synchronous and may add latency.

See [ci4-telegram](https://github.com/DevDadZa/ci4-telegram) for verification expiry and cooldowns.
Only the two signed server-to-server callback paths are exempt from CSRF; administrator routes are protected.

## Shield and deployment

Only active users in the `admin` group can access the workspace. Settings, tests and logout require
POST + CSRF. Create administrators with `php spark hub:admin`; Shield's `shield:user` CLI handles
other account maintenance (`php spark help shield:user`). Ordinary `user` accounts cannot enter the admin UI.

Public signup and magic links are disabled. Email verification/email 2FA require SMTP and Shield
action configuration and are **not enabled** by this starter. No MFA claim is made.

For deployment: install from the committed lockfile with `composer install --no-dev --prefer-dist`,
set a unique encryption key, production mode, HTTPS/correct `app.baseURL`, `cookie.secure = true`,
and a `public/` document root. Restrict write access to `writable/`. Configure the optional bridge
and health scheduler separately. Securely back up the database, key, vault and linked-device session.

No accounts, deployments, schedulers, messages or paid requests are created automatically. There
is no production queue or multi-tenant isolation. Check the provider before retrying failed sends:
timeouts can happen after a message was submitted. Rotate test credentials before real deployment.

## Tests

```sh
composer install
composer validate --strict
composer test
composer audit
```

Tests use in-memory SQLite initialized from SQL, temporary encrypted vaults and provider doubles.
They make no paid requests or real message sends. GitHub Actions is configured for PHP 8.2–8.4.
Live acceptance requires your provider accounts: verify login/roles, save/reload/clear credentials,
approved/denied recipients, QR pairing, and actual sends/receiving as applicable. Offline tests do not prove delivery.

## License

Proprietary for DevDad additions. Original CodeIgniter appstarter files retain their upstream MIT
license (see `LICENSE-CODEIGNITER`). Shield, Settings and other dependencies retain their licenses.
DevDad packages are proprietary; public visibility does not grant usage rights.

<!-- // Colossians 3:23 - Whatever you do, work at it with all your heart. -->
