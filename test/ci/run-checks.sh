#!/usr/bin/env bash
# Runs every check against two running MRBS containers.  Used by both run-local.sh and the
# GitHub Actions workflow, so add new checks and expected log messages here.
#
#   test/ci/run-checks.sh APP_CONTAINER NOBASE_CONTAINER [pytest arguments]
#
# Environment:
#   MRBS_URL         URL of APP_CONTAINER (default http://localhost:8080/)
#   MRBS_URL_NOBASE  URL of NOBASE_CONTAINER (default http://localhost:8081/)
#   PYTHON           Python with the test requirements installed (default python3)
set -euo pipefail

if [[ $# -lt 2 ]]; then
  echo "Usage: $0 APP_CONTAINER NOBASE_CONTAINER [pytest arguments]" >&2
  exit 2
fi
app=$1
nobase=$2
shift 2

cd "$(dirname "$0")/../.."

export MRBS_URL=${MRBS_URL:-http://localhost:8080/}
export MRBS_URL_NOBASE=${MRBS_URL_NOBASE:-http://localhost:8081/}
# test_emails.py reads the emails from the second container
export MRBS_MAIL_CONTAINER=$nobase

docker exec -i "$app" php < test/ci/security-checks.php
docker exec -i "$app" php < test/ci/password-reset-checks.php
docker exec -i "$app" php < test/ci/remote-user-checks.php

echo "Running tests against $MRBS_URL and $MRBS_URL_NOBASE"
"${PYTHON:-python3}" -m pytest test/ci -p no:cacheprovider "$@"

# test_area_rules.py sends rooms from two areas, which is refused with a warning
test/ci/check-php-log.sh "$app" 'The rooms must all be in the same area'
# The nobase instance logs the "No trusted base" warning on every request by design (see AuthDb.php)
test/ci/check-php-log.sh "$nobase" 'No trusted base available'
