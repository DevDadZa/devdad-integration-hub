# Verification record

Checked locally on 27 November 2026 (South Africa).

| Check | Result |
| --- | --- |
| App suite, PHP 8.2.26 | 36 tests, 85 assertions passed |
| App suite, PHP 8.3.14 | 36 tests, 85 assertions passed |
| App suite, PHP 8.4.0 | 36 tests, 85 assertions passed |
| Real Shield password sign-in and POST logout | Passed over local HTTP and in the browser |
| Anonymous / ordinary-user access restrictions | Passed |
| Credential save, encrypted reload and explicit removal | Passed; saved secret absent from rendered HTML |
| Real HTTP form without CSRF token | Could not change encrypted settings |
| All four setup screens | Loaded and visually checked dashboard, Telegram settings and WhatsApp QR page |
| Installed SDK service discovery | All four real package client classes resolved |
| Hub → saved settings → WhatsApp SDK → Node bridge → QR page | Passed against an offline test fixture; no account linked |
| Database | Plain SQLite SQL imported; nine application tables, no application migrations |
| Real provider sends / WhatsApp phone pairing | Not exercised by this application test run |
| MySQL/MariaDB import | SQL supplied; not executed on a live MySQL/MariaDB server |
| SMTP / email 2FA | Not configured or enabled |
| GitHub Actions | [View current hosted runs](https://github.com/DevDadZa/devdad-integration-hub/actions/workflows/tests.yml) |

The provider doubles exercise the actual SDK method names without spending API credit or sending
messages. The app's tests use an isolated in-memory database and temporary encrypted vaults.
The disposable browser preview account and dummy settings are removed after verification; the
starter has no default administrator or embedded provider credentials.

The individual package repositories contain their own test suites. Their previous live checks
do not prove this application's delivery: complete the README's live acceptance steps with your
own test accounts before deployment. In particular, WATI's local check does not validate its token,
and a provider submission result is not a delivery receipt.

<!-- // Colossians 3:23 - Whatever you do, work at it with all your heart. -->
