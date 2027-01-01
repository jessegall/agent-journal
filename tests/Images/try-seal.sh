#!/bin/sh
# Builds Dockerfile lines on a stand-in agent image in real Docker and checks which of them the journal uses. Each step
# prints yes or no, and everything it makes is removed at the end.
#   sh tests/Images/try-seal.sh <commit or folder>
set -eu

PREFIX=trial-seal-$$-
work=''
source=''

main() {
    [ $# -ge 1 ] || { printf 'Usage: sh tests/Images/try-seal.sh <commit or folder>\n' >&2; exit 2; }
    local here
    here=$(CDPATH='' cd -- "$(dirname -- "$0")" && pwd)
    work=$(mktemp -d "${TMPDIR:-/tmp}/trial-seal.XXXXXX")
    trap finish_run EXIT
    trap 'exit 1' INT TERM
    source=$(take_source "$1" "$here")
    cp "$here/seal.php" "$work/"
    chmod -R a+rX "$work"
    docker build -q -f "$source/.docker/app/Dockerfile" --target console -t "${PREFIX}app" "$source"
    mkdir "$work/base"
    in_app php /trial/seal.php base > "$work/base/Dockerfile"
    docker build -q -t "${PREFIX}base" "$work/base"
    in_app php /trial/seal.php check "$PREFIX"
}

# Prints the folder with the files to try: a folder as it stands, or a commit of the repository this script stands in.
take_source() {
    local from=$1 here=$2 root
    if [ -d "$from" ]; then
        (CDPATH='' cd -- "$from" && pwd)
        return
    fi
    root=$(git -C "$here" rev-parse --show-toplevel)
    GIT_INDEX_FILE="$work/index" git -C "$root" read-tree "$from"
    GIT_INDEX_FILE="$work/index" git -C "$root" checkout-index --all --prefix="$work/source/"
    printf '%s\n' "$work/source"
}

# Runs one command of the journal, with the machine's Docker as the one it builds agent images on.
in_app() {
    docker run --rm --name "${PREFIX}console" -w /app --user root \
        -e "APP_KEY=base64:$(head -c 32 /dev/urandom | base64)" \
        -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e CACHE_STORE=array -e SESSION_DRIVER=array \
        -e QUEUE_CONNECTION=sync -e BROADCAST_CONNECTION=null -e LOG_CHANNEL=stderr \
        -e JOURNAL_DOCKER_SOCKET=/var/run/docker.sock \
        -v /var/run/docker.sock:/var/run/docker.sock -v "$work/seal.php:/trial/seal.php:ro" \
        "${PREFIX}app" "$@"
}

finish_run() {
    local status=$? name
    trap - EXIT
    docker rm -f -v "${PREFIX}console" > /dev/null 2>&1 || :
    docker images --format '{{.Repository}}:{{.Tag}}' | while read -r name; do
        case "$name" in "${PREFIX}"*) docker image rm -f "$name" > /dev/null 2>&1 || : ;; esac
    done
    rm -rf -- "$work"
    exit "$status"
}

main "$@"
