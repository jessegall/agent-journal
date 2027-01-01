#!/bin/sh
# Every way a script starts jq: jq in a comment starts nothing.
main() {
    local name pid='' list
    command -v jq > /dev/null 2>&1 || return 1
    HOME=/dev/null jq . "$1"
    printf '%s' "$1" | HOME=/dev/null jq -r '.name # jq . in a text'
    name=$(HOME=/dev/null jq -r '.name' "$1")
    echo "jq . is words, $(HOME=/dev/null jq -r .a "$1") runs"
    [ -s "$1" ] && HOME=/dev/null jq -e . "$1" ||
        HOME=/dev/null jq -n '{}'
    if ! HOME=/dev/null LC_ALL=C jq -e . "$1"; then HOME=/dev/null exec jq . "$1"; fi
    printf '%s\n' "$1" |
        HOME=/dev/null jq -c '
            .jq
        ' | HOME=/dev/null jq .
    case "$1" in jq) HOME=/dev/null jq . ;; *) pid=${pid:-$(HOME=/dev/null jq -r .pid "$1")} ;; esac
    list=$(cat << END
jq . stays, $(HOME=/dev/null jq -r .b "$1") runs
END
    )
    HOME=/dev/null "$1/bin/jq" --version
}

main "$@"
