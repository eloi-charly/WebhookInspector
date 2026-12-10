# Webhook Inspector

A developer tool for generating temporary webhook URLs, capturing incoming HTTP requests, inspecting them, replaying them, and verifying their HMAC signatures.


## Why This Project

When integrating services such as Shopify, Stripe, or GitHub, it can be difficult to see exactly what is being sent to an endpoint: headers, payloads, and signatures.

Webhook Inspector provides a zero-configuration testing endpoint and a web interface to inspect and analyze every incoming request.

## MVP Features

| Module | Description |
|---|---|
| **Endpoints** | Generate unique URLs using cryptographically secure tokens, with configurable lifetimes of 1 hour, 24 hours (default), or 7 days. Endpoints can be disabled or deleted. |
| **Capture** | Receive GET, POST, PUT, PATCH, DELETE, and OPTIONS requests. Support JSON, XML, form data, text, and binary payloads. Preserve raw request bodies exactly as received. Default payload size limit: 1 MB. |
| **Inspection** | Browse incoming requests and inspect their details (general information, headers, query parameters, and body). Format JSON and XML payloads and mask sensitive data. |
| **Replay** | Resend a request to an authorized URL, with editable headers, body, and HTTP method. Maintain a separate replay history and implement SSRF protection. |
| **History** | Chronological sorting and filtering by HTTP method, date, and identifier. Automatically clean up expired data (24-hour retention by default). |
| **HMAC** | Verify HMAC-SHA256 and HMAC-SHA512 signatures against the raw request body. Supported results: `VALID`, `INVALID`, `NOT_FOUND`. Encrypt stored secrets. |

## Typical Workflow

1. Create an endpoint and copy its URL.
2. Configure the source application to send its webhooks to that URL.
3. View incoming requests in the web interface.
4. Replay a request to your application or verify its HMAC signature.
5. The endpoint expires automatically, and its associated data is subsequently deleted.

## Frontend assets

The interface assets are compiled with Webpack Encore. After installing the Composer dependencies, install the JavaScript dependencies and compile assets:

```sh
npm install
npm run dev
```

Use `npm run watch` during development or `npm run build` for a production build.

## Run with Docker (production)

The host only needs Docker Engine and the Docker Compose v2 plugin. PHP, Node.js,
Composer and PostgreSQL are all installed and built inside the images. Copy or
clone the project onto the target machine, then run the commands below from the
project directory.

1. Create your local environment file and set the secrets:

   ```sh
   cp .env.docker.example .env.docker
   ```

   Generate a unique `APP_SECRET` with `openssl rand -hex 32` and choose a
   `POSTGRES_PASSWORD`. `.env.docker` is ignored by Git.

2. Build and start the application:

   ```sh
   docker compose --env-file .env.docker -f compose.yaml up -d --build
   ```

   The first build compiles the front-end assets, installs the Composer
   dependencies and compiles the `pdo_pgsql` PHP extension. The application
   container then waits for PostgreSQL, runs the migrations automatically and
   warms the Symfony cache.

3. Open <http://localhost:8080> (or the port configured with `APP_PORT`).

Useful commands:

```sh
# Follow application logs
docker compose --env-file .env.docker -f compose.yaml logs -f app

# Rebuild after a code change
docker compose --env-file .env.docker -f compose.yaml up -d --build

# Stop the application (the database volume is preserved)
docker compose --env-file .env.docker -f compose.yaml down

# Back up the database
docker compose --env-file .env.docker -f compose.yaml exec -T database \
  sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' > backup.sql
```

The PostgreSQL data lives in the `webhook-inspector_database_data` Docker volume.
`docker compose ... down -v` deletes it permanently.

Important notes:

- Keep `APP_SECRET` stable. HMAC secrets are encrypted with it; changing it makes
  existing encrypted secrets impossible to decrypt.
- The development migrations in `migrations/` are SQLite-specific. Production
  uses the PostgreSQL migrations in `migrations_postgres/`, selected by the
  `when@prod` block in `config/packages/doctrine_migrations.yaml`. Generate new
  migrations for both paths when the schema changes.
- `compose.override.yaml` is only a development convenience: it publishes
  PostgreSQL on `127.0.0.1:5432` so local tools can connect. The production
  command above uses `-f compose.yaml` and does not apply it.
- If a reverse proxy (Nginx, Traefik, Caddy, ...) sits in front of the container,
  configure Symfony's `framework.trusted_proxies` so generated webhook URLs use
  the public host and protocol from the `X-Forwarded-*` headers.
