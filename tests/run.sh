#!/bin/bash
# Run all tests. Optional argument: a site address for the page smoke test,
# e.g.  tests/run.sh http://localhost:8081
cd "$(dirname "$0")/.." || exit 1
PHP=$(command -v php || echo /opt/homebrew/bin/php)
status=0
echo "== Unit tests";        "$PHP" -d error_reporting=24575 tests/unit.php || status=1
echo; echo "== Integration tests (test database)"; "$PHP" -d error_reporting=24575 tests/integration.php || status=1
if [ -n "$1" ]; then
  echo; echo "== Page smoke test"; "$PHP" -d error_reporting=24575 tests/smoke.php "$1" || status=1
fi
exit $status
