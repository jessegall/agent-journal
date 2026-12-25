#!/bin/sh
# Records the requests of each command of the built-in GitHub command line, for the test of what agents may read of the
# repositories of a chat. GitHub is made up here: no login is used and nothing reaches it but two downloads.
#   docker exec -w /app <container with PHP> sh tools/github-commands/record.sh
set -eu

SCHEMA=https://docs.github.com/public/fpt/schema.docs.graphql
RECORDING=domain/Integrations/tests/Fixtures/github-commands.json

FOLDER=

main() {
    local root
    root=$(cd "$(dirname "$0")/../.." && pwd)
    FOLDER=$(mktemp -d "${TMPDIR:-/tmp}/github-commands.XXXXXX")
    trap 'rm -rf "$FOLDER"' EXIT
    fetch_command_line "$root/app/Drivers/resources/locks/$(name_platform)/gh.lock" "$FOLDER"
    curl -fsSL -o "$FOLDER/schema.graphql" "$SCHEMA"
    php "$root/tools/github-commands/record.php" "$FOLDER" "$root/$RECORDING"
}

name_platform() {
    case $(uname -m) in
        aarch64 | arm64) echo linux-arm64 ;;
        *) echo linux-amd64 ;;
    esac
}

# Puts the version of the agent images in the folder, after its checksum was compared.
fetch_command_line() {
    local lock=$1 folder=$2 name sum address
    grep -v '^#' "$lock" | while read -r name sum address; do
        curl -fsSL -o "$folder/gh.tar.gz" "$address"
        echo "$sum  $folder/gh.tar.gz" | sha256sum -c >/dev/null || { echo "$name is another file" >&2; exit 1; }
        tar xzf "$folder/gh.tar.gz" -C "$folder" --strip-components=1
    done
}

main "$@"
