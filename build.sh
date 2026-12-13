#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
php -d phar.readonly=0 build.php
