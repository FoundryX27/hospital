# Deployment Guide — foundryX (Linux Production)

1. Provision a Linux server (Ubuntu 22.04/24.04) with Nginx/Apache, PHP 8.1+ (`php-fpm`, `mysqli`, `zip`, `xml`, `mbstring`, `fileinfo`), and MySQL 8 / MariaDB 10.6+.
2. Clone the repository to `/var/www/foundryx` and configure `.env` from `.env.example` (never commit `.env`).
3. Create a dedicated production database and run SQL migrations in order:
   - `myhmsdb.sql` (base schema)
   - `migrations/upgrade_v2.sql`
   - `migrations/import_export_v1.sql`
   - `migrations/medora_saas_v1.sql`
4. Configure HTTPS (Let's Encrypt / Certbot) and restrict direct web access to `migrations/` and `.env`.
5. Set up daily encrypted `mysqldump` backups via cron and test restoration quarterly.
