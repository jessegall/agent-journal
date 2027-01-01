#!/bin/sh
# Builds the images of a commit's checkout on another machine that has Docker, over ssh, and brings them here, checked
# by their layers. Run from the journal's folder; fails when one did not arrive:
#   sh scripts/lib/build-elsewhere.sh <ssh host> <checkout> <service>...
set -eu

lib=$(dirname "$0")
. "$lib/settings.sh"
. "$lib/build.sh"
. "$lib/image-inputs.sh"
. "$lib/development-release.sh"
. "$lib/ready-images.sh"
. "$lib/../../resources/terminal/lib/texts.sh"

main() {
    local checkout mark definitions here there service dockerfile target args failed=0
    MACHINE=$1 checkout=$2
    shift 2
    case $MACHINE in ''|-*) return 1 ;; esac
    mark=$(print_commit_mark "$checkout") || return 1
    here=$(docker info --format '{{.Architecture}}') || return 1
    there=$(run_there "docker info --format '{{.Architecture}}'" < /dev/null) || return 1
    [ "$here" = "$there" ] || return 1
    definitions=$(print_image_definitions "$checkout" "$@") || return 1
    FOLDER_THERE=$(run_there 'mktemp -d' < /dev/null) || return 1
    trap 'run_there "rm -rf -- $(quote "$FOLDER_THERE")" < /dev/null > /dev/null 2>&1 || :' 0
    git -C "$checkout" archive --format=tar HEAD |
        run_there "umask 022 && chmod 755 $(quote "$FOLDER_THERE") && tar -xf - -C $(quote "$FOLDER_THERE")" || return 1
    while IFS='	' read -r service _ dockerfile target args; do
        if build_there "$(name_ready_image "$service" "$mark")" "$dockerfile" "$target" "$args" < /dev/null &&
            bring_here "$service" "$mark" < /dev/null; then
            print_text images.built_elsewhere name "$service"
        else
            failed=1
        fi
    done << LIST
$definitions
LIST
    return "$failed"
}

# Runs the line in a shell of the other machine, where a login without a terminal may not find Docker by itself.
run_there() {
    ssh -o BatchMode=yes -o ConnectTimeout=10 -o ServerAliveInterval=15 -o ServerAliveCountMax=4 "$MACHINE" \
        "PATH=\"\$PATH:/usr/local/bin:/opt/homebrew/bin:\$HOME/.orbstack/bin\"; export PATH; $1"
}

# The text as one word of a shell line.
quote() {
    printf "'"
    printf '%s' "$1" | sed "s/'/'\\\\''/g"
    printf "'"
}

# Quiet, so the log of the update holds no line of what was compiled elsewhere:
#   build_there <name> <Dockerfile> <stage or -> <build arguments with tabs between>
build_there() {
    local line argument
    line="docker build --quiet --file $(quote "$FOLDER_THERE/$2") --label $READY_MADE_LABEL --tag $(quote "$1")"
    line="$line --label $(quote "$(print_installation_label)")"
    [ "$3" = - ] || line="$line --target $(quote "$3")"
    set -f
    local IFS='	'
    for argument in $4; do
        line="$line --build-arg $(quote "$argument")"
    done
    set +f
    run_there "$line $(quote "$FOLDER_THERE")"
}

# Loads the image here and keeps it only with the layers it has there; older ones of the service go on both machines:
#   bring_here <service> <mark>
bring_here() {
    local name theirs ours format='{{json .RootFS.Layers}}'
    name=$(name_ready_image "$1" "$2")
    run_there "docker save $(quote "$name")" | docker load > /dev/null || return 1
    if ! { theirs=$(run_there "docker image inspect --format '$format' $(quote "$name")") &&
        ours=$(docker image inspect --format "$format" "$name") && [ "$theirs" = "$ours" ]; }; then
        docker image rm "$name" > /dev/null 2>&1 || :
        print_text images.other_machine_differs name "$1"
        return 1
    fi
    docker image ls --format '{{.Tag}}' "journal-ready/$1" | while read -r theirs; do
        [ "$theirs" = "$2" ] || docker image rm "journal-ready/$1:$theirs" > /dev/null 2>&1 || :
    done
    run_there "docker image ls --format '{{.Tag}}' journal-ready/$1 | while read -r tag; do
        [ \"\$tag\" = $2 ] || docker image rm journal-ready/$1:\"\$tag\" > /dev/null 2>&1 || :; done" || :
}

main "$@"
