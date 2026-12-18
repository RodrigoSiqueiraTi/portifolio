#!/bin/sh
set -eu

data_dir=/var/lib/portfolio-leads
# Only grant write access when EasyPanel has attached the persistent volume.
if awk -v target="$data_dir" '$5 == target { found=1 } END { exit !found }' /proc/self/mountinfo; then
    chown www-data:www-data "$data_dir"
    chmod 0700 "$data_dir"
else
    echo "Portfolio contact storage mount absent; submissions disabled." >&2
fi

exec docker-php-entrypoint "$@"
