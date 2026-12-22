#!/usr/bin/env bash
# Builds product_feed.fcmod.zip and its .sha256 from package/
# Usage: ./build.sh [folder]   (default: the repository's dist/)
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd)
out=${1:-$here/dist}
if [[ $# -eq 0 && -d "$here/../../upload" ]]; then
  out=$here/../../dist
fi
mkdir -p "$out"
out=$(cd "$out" && pwd)

# The file name is the extension's code: never put the version in it
rm -f "$out/product_feed.fcmod.zip"
(cd "$here/package" && zip -qrX "$out/product_feed.fcmod.zip" . -x '*.DS_Store')
(cd "$out" && sha256sum product_feed.fcmod.zip > product_feed.fcmod.zip.sha256)
echo "$out/product_feed.fcmod.zip"
