# My Extension extension for XigmaNAS

[![ci](https://github.com/rucko24/xigmanas-myext-extension/actions/workflows/ci.yml/badge.svg)](https://github.com/rucko24/xigmanas-myext-extension/actions/workflows/ci.yml)
[![release](https://img.shields.io/github/v/release/rucko24/xigmanas-myext-extension)](https://github.com/rucko24/xigmanas-myext-extension/releases/latest)

<!-- template -->
## This is a template

A starting point for XigmaNAS extensions. On GitHub press **Use this template**, name the repository
`xigmanas-<name>-extension`, clone it and run once:

```sh
sh new-extension.sh <name> "<Title>"
```

Then:

1. `bin/<name>-service`: the program your extension runs.
2. `gui/<name>_ext.php`: what the **Settings** tab shows.
3. `<name>-ext`: the commands the page needs, and the files `delete_folder` expects.
4. `tests/`: add the tests of what you wrote.
<!-- /template -->

## What it does

Extensions > My Extension in the WebGUI:

- **Settings**: whether the service runs, start and stop.
- **Log**: the last messages of the service.
- **Maintenance**: version, **Refresh**, **Update** from the last release on GitHub and **Uninstall**.

## Install

On the NAS, as root, writing your pool or disk instead of `MYPOOL`:

```sh
mkdir -p /mnt/MYPOOL/extensions/myext && cd /mnt/MYPOOL/extensions/myext && fetch -o myext.tar.gz https://github.com/rucko24/xigmanas-myext-extension/releases/latest/download/myext.tar.gz && tar -xzf myext.tar.gz --strip-components 1 && rm myext.tar.gz && sh myext-ext install
```

## A release

Write the number in `version` and its line at the top of `CHANGELOG`, commit, and push a tag
`v<number>`. GitHub runs the checks and drafts the release, publish it.

## Tests

`cd tests && composer install && composer test`. The tests of the page need Chrome and `XIGMANAS_SRC`,
the sources of XigmaNAS; `tests/freebsd.sh` runs in a throwaway FreeBSD.
