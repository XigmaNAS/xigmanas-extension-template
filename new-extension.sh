#!/bin/sh
# Turns this template into your extension, once, in the folder of the new repository:
#   sh new-extension.sh <name> "<Title>"      for example: sh new-extension.sh syncthing "Syncthing"
# The repository on GitHub is expected to be XigmaNAS/xigmanas-<name>-extension.
set -eu
cd "$(dirname "$0")"

name=${1:-}
title=${2:-}
case "${name}" in ''|*[!a-z0-9]*|[0-9]*) echo "the name: small letters and digits, a letter first" >&2; exit 1 ;; esac
case "${title}" in ''|*[!A-Za-z0-9\ .-]*) echo "the title: letters, digits, spaces, dots and hyphens" >&2; exit 1 ;; esac
[ -f myext-ext ] || { echo "there is no template here" >&2; exit 1; }
upper=$(echo "${name}" | tr '[:lower:]' '[:upper:]')

# the part of the README about the template goes away
sed '/<!-- template -->/,/<!-- \/template -->/d' README.md > README.new && mv README.new README.md
# the badges of the new repository, under the title
repo="https://github.com/XigmaNAS/xigmanas-${name}-extension"
awk -v repo="${repo}" '{ print } NR == 1 {
	print ""
	print "[![ci](" repo "/actions/workflows/ci.yml/badge.svg)](" repo "/actions/workflows/ci.yml)"
	print "[![release](https://img.shields.io/github/v/release/" substr(repo,20) ")](" repo "/releases/latest)"
}' README.md > README.new && mv README.new README.md
find . -type f ! -path './.git/*' ! -path './tests/vendor/*' ! -name new-extension.sh | while read -r file; do
	sed -e "s/My Extension/${title}/g" -e "s/myext/${name}/g" -e "s/MYEXT/${upper}/g" "${file}" > "${file}.new"
	cat "${file}.new" > "${file}"
	rm -f "${file}.new"
done
mv myext-ext "${name}-ext"
mv bin/myext-service "bin/${name}-service"
mv gui/myext_ext.php "gui/${name}_ext.php"
mv gui/myext-lib.inc "gui/${name}-lib.inc"
mv gui/ext/myext "gui/ext/${name}"
mv "gui/ext/${name}/myext.js" "gui/ext/${name}/${name}.js"
mv "gui/ext/${name}/myext.css" "gui/ext/${name}/${name}.css"
rm -f tests/unit/TemplateTest.php new-extension.sh
echo "Done: ${title}. Now write what the service does in bin/${name}-service and the Settings tab."
