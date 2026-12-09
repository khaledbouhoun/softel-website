#!/usr/bin/env bash
# Runs ON THE SERVER (piped over ssh by .github/workflows/deploy.yml).
# Usage: bash -s -- <commit-sha>
# Mirrors DEPLOYMENT_GUIDE.md "Deploying > Website". Expects the built assets in ~/web-build-new.
set -euo pipefail

SHA="${1:?usage: deploy-server.sh <commit-sha>}"
P=/opt/cpanel/ea-php83/root/usr/bin/php
C="$P $(command -v composer)"
APP="$HOME/softel-website"
WEB="$HOME/public_html"

[ -d "$HOME/web-build-new" ] || { echo "ERROR: ~/web-build-new missing (assets not uploaded)"; exit 1; }
cd "$APP"

if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
  echo "ERROR: working tree on server is not clean:"; git status --short --untracked-files=no; exit 1
fi

PREV=$(git rev-parse HEAD)

# --- 1. Backup (website only; CRM is not touched by this deploy) ---
umask 077
B="$HOME/backups/website-predeploy-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$B"
[ -f database/database.sqlite ] && cp database/database.sqlite "$B/website.sqlite"
tar czf "$B/public_html.tgz" -C "$HOME" public_html
echo "$PREV" > "$B/website-commit.txt"
# keep the 10 most recent automatic backups
ls -dt "$HOME"/backups/website-predeploy-* 2>/dev/null | tail -n +11 | xargs -r rm -rf
echo "Backup: $B"

on_error() {
  echo
  echo "!!! DEPLOY FAILED. Previous commit: $PREV   Backup: $B"
  echo "!!! Rollback: cd $APP && git checkout $PREV && $C install --no-dev --optimize-autoloader && $P artisan optimize:clear && uapi NginxCaching clear_cache"
  echo "!!! (restore public_html from $B/public_html.tgz if assets were already swapped)"
}
trap on_error ERR

# --- 2. Code: deploy exactly the commit that was built and tested ---
git fetch origin main
git checkout main
git merge --ff-only "$SHA"
$C install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# --- 3. Frontend assets ---
rm -rf public/build && mv "$HOME/web-build-new" public/build
rm -rf "$WEB/build" && cp -r public/build "$WEB/build"
cp -r public/images/. "$WEB/images/"
cp public/robots.txt public/favicon.ico "$WEB/"

# .htaccess: repo version + keep the cPanel/CloudLinux blocks of the live file.
# Do NOT touch public_html/index.php (deployment copy pointing at the app).
if grep -q 'CLOUDLINUX ENV VARS CONFIGURATION BEGIN' "$WEB/.htaccess"; then
  { cat public/.htaccess; echo; sed -n '/CLOUDLINUX ENV VARS CONFIGURATION BEGIN/,$p' "$WEB/.htaccess"; } > /tmp/ht.$$
  mv /tmp/ht.$$ "$WEB/.htaccess"
else
  echo "WARN: CloudLinux marker not found in live .htaccess; leaving it unchanged"
fi

# --- 4. Database + caches ---
$P artisan migrate --force
$P artisan optimize:clear
$P artisan config:cache && $P artisan route:cache && $P artisan view:cache && $P artisan event:cache
uapi NginxCaching clear_cache >/dev/null

echo "Deployed $(git rev-parse --short HEAD) (was $(echo "$PREV" | cut -c1-8))"
