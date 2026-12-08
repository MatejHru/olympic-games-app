# Olympic Games App

A Slovak-language PHP and MariaDB catalogue of Olympic athletes and results. Browse, filter and sort results or open an athlete’s profile. Local accounts use passwords and time-based one-time codes. Editors can load athletes, results and Games from CSV.

## Screenshots

The catalogue and athlete profile use fictional demo entries.

![Olympic results with year and sport filters](docs/screenshots/athletes.jpg)

![Profile and Olympic results for a fictional athlete](docs/screenshots/athlete-detail.jpg)

## Run locally

```sh
docker compose up --build -d
```

Open [localhost:8103](http://127.0.0.1:8103/). MariaDB initializes the schema and loads two fictional athletes and their results. Register from the web interface, scan the QR code in a TOTP authenticator, then use the six-digit code at login. Test accounts and data persist in the local Docker volume. Stop the app with `docker compose down`.

## Try the import

1. Create a local `.env` from `.env.example`. Set `OLYMPICS_EDITORS` to your registered account’s email address and apply the change with `docker compose up -d app`.
2. Sign in with that local account and open **Import športovcov**. Select [Games](examples/import/01-olympijske-hry.csv) in **Hárok 2** and [athletes and results](examples/import/02-sportovci-a-vysledky.csv) in **Hárok 1**. Submit both files together.
3. Browse **Olympionici** and filter for **2080** or **2082**. The sample includes two fictional Games and four results for three athletes.

To check validation, upload the [invalid-date sample](examples/import/03-neplatny-datum.csv) separately in **Hárok 1**. The importer skips its one row. Editor accounts can also clear the Olympic data.

## Configuration

- Google sign-in is optional. Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` and `GOOGLE_REDIRECT_URI`. The redirect URI must match the OAuth callback registered for your client. For local testing, use the same host in the browser and in the registered callback. Google and local accounts have separate identities.
- Set `OLYMPICS_PORT` to change the local port. The database is reachable only from the Compose network.

The image serves `node45/src1/`. PHP configuration and Composer dependencies live outside the document root in `hrusovsky_zadanie1/`. The schema and fictional seed are in `db/`. Use the Docker configuration for local review.
