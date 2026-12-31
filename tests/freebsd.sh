#!/bin/sh
#
# The extension starts its service, stops it and keeps it stopped after a boot. For a throwaway
# machine (CI, a jail), as root. It refuses to run where there is a XigmaNAS.
# Usage: sh tests/freebsd.sh
#
set -eu

src=$( cd "$( dirname "$0" )/.." && pwd )

fail() { echo "FAILED: $1"; exit 1; }

if [ -e /etc/prd.name ]; then
	echo "This is a XigmaNAS, nothing is touched."
	exit 1
fi
work=$( mktemp -d /tmp/myext.XXXXXX )
export MYEXT_ROOT="${work}"
mkdir -p "${work}/ext"
cp -R "${src}/myext-ext" "${src}/bin" "${src}/gui" "${src}/version" "${work}/ext/"
ext() { sh "${work}/ext/myext-ext" "$@"; }
cleanup()
{
	ext stop > /dev/null 2>&1 || true
	rm -rf "${work:?}"
}
trap cleanup EXIT

running() { pgrep -F "${work}/var/run/myext-ext.pid" > /dev/null 2>&1; }

ext boot || fail "boot"
[ -L "${work}/usr/local/www/myext_ext.php" ] || fail "the page is not linked"
sleep 2
running || fail "the service does not run"
grep -q "still here" "${work}/var/log/myext.log" || fail "nothing in the log"
[ "$( ext version | wc -w )" -eq 2 ] || fail "version"
ext stop || fail "stop"
if running; then fail "the service is still running"; fi
ext boot || fail "boot again"
if running; then fail "a boot starts what was stopped"; fi
ext start || fail "start"
running || fail "start does not start"
ext stop || fail "stop again"
echo OK
