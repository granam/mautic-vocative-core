#!/bin/bash
# Installs a fresh throwaway Mautic with the plugin, runs the smoke test and sends real emails.
# Usage: tools/e2e/run.sh <repository of the plugin> <build directory> <bundle>, Mautic image in MAUTIC_IMAGE.
# With INSTALL=composer Composer installs the plugin and removes it at the end, otherwise its files are just copied.
set -o errexit -o nounset -o pipefail
e2e_dir="$(cd "$(dirname "$0")" && pwd)"
EXPECTATIONS="$(cd "$1/e2e" && pwd)"
PLUGIN_SOURCE="$(cd "$2/$3" && pwd)"
SECOND_PLUGIN_SOURCE="$(cd "$2/SecondVocativeBundle" && pwd)"
PLUGIN_DIR="$3"
INSTALL="${INSTALL:-copy}"
package=$(sed -n 's/^ *"name": "\(.*\)",$/\1/p' "$PLUGIN_SOURCE/composer.json")
PROJECT="$(echo "e2e-$PLUGIN_DIR-$(basename "$MAUTIC_IMAGE")" | tr 'A-Z' 'a-z' | tr -c 'a-z0-9\n' '-')"
export EXPECTATIONS PLUGIN_SOURCE SECOND_PLUGIN_SOURCE PLUGIN_DIR MAUTIC_IMAGE PROJECT
compose=(docker compose --project-directory "$e2e_dir" --file "$e2e_dir/compose.yaml")
in_mautic=("${compose[@]}" exec -T -u www-data -e PLUGIN_DIR="$PLUGIN_DIR" -e HOME=/tmp -w /var/www/html mautic)

# Composer's --quiet hides even the reason of a failure.
# Without Mautic's own scripts: they run npm, which the image's web user has no rights for.
run_composer() {
    local output
    output=$("${in_mautic[@]}" composer "$@" --no-interaction --no-progress --no-scripts 2>&1) || { echo "$output"; return 1; }
}

cleanup() { "${compose[@]}" down --volumes --remove-orphans > /dev/null 2>&1; }
trap cleanup EXIT
cleanup

echo "=== $MAUTIC_IMAGE with $PLUGIN_SOURCE as plugins/$PLUGIN_DIR ($INSTALL)"
"${compose[@]}" up --detach --wait db mailpit > /dev/null 2>&1
"${compose[@]}" up --detach mautic > /dev/null 2>&1
ready=no
for attempt in $(seq 1 90); do
    if "${in_mautic[@]}" curl --silent --output /dev/null http://localhost 2> /dev/null; then
        ready=yes
        break
    fi
    sleep 2
done
if [ "$ready" = no ]; then
    "${compose[@]}" logs mautic | tail -n 40
    echo "FAIL Mautic does not answer"
    exit 1
fi
if [ "$INSTALL" = composer ]; then
    version=$(sed -n "s/^ *'version' => '\(.*\)',$/\1/p" "$PLUGIN_SOURCE/Config/config.php")
    "${in_mautic[@]}" composer config repositories.plugin \
        "{\"type\":\"path\",\"url\":\"/plugin\",\"options\":{\"symlink\":false,\"versions\":{\"$package\":\"$version\"}}}"
    run_composer require "$package:$version"
else
    "${in_mautic[@]}" cp -r /plugin "docroot/plugins/$PLUGIN_DIR"
fi
# Not mounted: the image's entrypoint changes the owner of this file and ends when it can not.
"${in_mautic[@]}" cp /e2e/local.php config/local.php
"${in_mautic[@]}" php bin/console cache:clear --env=prod > /dev/null
"${in_mautic[@]}" php bin/console mautic:install:data --force --env=prod > /dev/null
clear_cache() { "${in_mautic[@]}" php bin/console cache:clear --env=prod > /dev/null; }
status=0
"${in_mautic[@]}" php /e2e/smoke.php || status=1
"${in_mautic[@]}" php /e2e/send.php || status=1
"${in_mautic[@]}" touch /tmp/e2e-batch
clear_cache
"${in_mautic[@]}" php /e2e/send-batch.php || status=1

echo "--- with a second vocative plugin"
"${in_mautic[@]}" cp -r /second-plugin docroot/plugins/SecondVocativeBundle
clear_cache
"${in_mautic[@]}" php /e2e/more-plugins.php fallback || status=1
"${in_mautic[@]}" touch /tmp/e2e-locale
clear_cache
"${in_mautic[@]}" php /e2e/more-plugins.php locale || status=1
# Mautic refuses to save the configuration with a site language it has no pack for, Latvian one
"${in_mautic[@]}" rm /tmp/e2e-locale
clear_cache
"${in_mautic[@]}" php /e2e/more-plugins.php setting || status=1
if [ -n "${KEEP_RUNNING:-}" ]; then
    trap - EXIT
    echo "Mautic stays up, remove it by: docker compose --project-name $PROJECT down --volumes"
    exit "$status"
fi
"${in_mautic[@]}" rm -r docroot/plugins/SecondVocativeBundle
clear_cache

if [ "$INSTALL" = composer ]; then
    run_composer remove "$package"
    clear_cache
    if "${in_mautic[@]}" test -e "docroot/plugins/$PLUGIN_DIR"; then
        echo "FAIL Composer left docroot/plugins/$PLUGIN_DIR behind"
        status=1
    fi
    "${in_mautic[@]}" curl --silent --show-error --fail --output /dev/null http://localhost/s/login || status=1
    [ "$status" -ne 0 ] || echo "ok   Mautic runs after the plugin was removed by Composer"
fi
exit "$status"
