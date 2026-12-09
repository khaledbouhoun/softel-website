#!/usr/bin/env bash

set -Eeuo pipefail

APP_ROOT="/home/softel/softel-website"
WEB_ROOT="/home/softel/public_html"
BACKUP_ROOT="/home/softel/backups/softel-website"
DEPLOY_COMMIT="${1:?Usage: deploy-server.sh <commit-sha>}"

previous_commit="$(git -C "$APP_ROOT" rev-parse HEAD)"
backup_dir="$BACKUP_ROOT/$(date +%Y%m%d-%H%M%S)-$previous_commit"

rollback_hint() {
    status=$?
    echo "Deployment failed (exit $status). Previous commit: $previous_commit" >&2
    echo "Backup directory: $backup_dir" >&2
    echo "To roll back: cd $APP_ROOT && git reset --hard $previous_commit" >&2
    echo "Then re-run the public-file sync from this script's deploy step." >&2
    exit "$status"
}
trap rollback_hint ERR

command -v rsync >/dev/null || {
    echo "rsync is required on the server to deploy public files safely." >&2
    exit 1
}

mkdir -p "$backup_dir"

# Keep a recoverable copy of the served files. Secrets remain on the server.
tar -C "$WEB_ROOT" \
    --exclude=".well-known" \
    --exclude="crm" \
    -czf "$backup_dir/public_html.tar.gz" .

if [[ -f "$APP_ROOT/database/database.sqlite" ]]; then
    cp "$APP_ROOT/database/database.sqlite" "$backup_dir/database.sqlite"
fi

git -C "$APP_ROOT" fetch --prune origin main
git -C "$APP_ROOT" cat-file -e "$DEPLOY_COMMIT^{commit}"
git -C "$APP_ROOT" checkout --force main
git -C "$APP_ROOT" reset --hard "$DEPLOY_COMMIT"

cd "$APP_ROOT"

composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# The server uses a custom front controller and Apache configuration. Keep them,
# along with ACME validation and the CRM symlink, while updating site assets.
rsync -a --delete \
    --exclude=".htaccess" \
    --exclude=".user.ini" \
    --exclude=".well-known" \
    --exclude="crm" \
    --exclude="index.php" \
    "$APP_ROOT/public/" "$WEB_ROOT/"

chmod -R ug+rw storage bootstrap/cache

# Retain the ten latest local recovery points.
mapfile -t backups < <(find "$BACKUP_ROOT" -mindepth 1 -maxdepth 1 -type d -printf '%T@ %p\n' | sort -nr | awk 'NR > 10 {print $2}')
if (( ${#backups[@]} )); then
    rm -rf -- "${backups[@]}"
fi

echo "Deployment complete: $DEPLOY_COMMIT"
