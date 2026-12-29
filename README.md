# Farm Weather Updates (AgriBoost)

PHP web application for managing farmers, weather forecasts, agricultural pest control tips, and users, backed by **Cloudflare D1** and configured for **Render** deployment via Docker.

## Architecture
- **Web App**: PHP 8.2 + Apache (`agric/agric/`)
- **Database**: Cloudflare D1 (`onlineshoppingmanagement`) connected over the Cloudflare D1 REST API (`agric/agric/zvinodiwa/database.php`)
- **Schema**: `d1_schema.sql` (SQLite schema + seed data)
- **Deployment**: `Dockerfile` + `render.yaml`

## Default Login
- **Username**: `admin`
- **Password**: `12345`

## Deploy to Render
1. Push this repository to GitHub.
2. In Render, click **New + -> Blueprint** (or **New + -> Web Service** with Docker runtime) and connect this repository.
3. Set the required environment variable in Render Dashboard:
   - `CLOUDFLARE_ACCOUNT_ID`
   - `CLOUDFLARE_D1_DATABASE_ID`
   - `CLOUDFLARE_D1_DATABASE_NAME` (`onlineshoppingmanagement`)
   - `CLOUDFLARE_API_TOKEN` (keep secret — never commit to Git)
4. Render will build the Docker image and serve the app on `$PORT` with health check `/health.php`.
