#!/bin/sh
# Every way a script starts jq: jq in a comment starts nothing.
main() {
    local name pid='' list
    command -v jq > /dev/null 2>&1 || return 1
    jq . "$1"
    printf '%s' "$1" | jq -r '.name # jq . in a text'
    name=$(jq -r '.name' "$1")
    echo "jq . is words, $(jq -r .a "$1") runs"
    [ -s "$1" ] && jq -e . "$1" ||
        jq -n '{}'
    if ! LC_ALL=C jq -e . "$1"; then exec jq . "$1"; fi
    printf '%s\n' "$1" |
        jq -c '
            .jq
        ' | HOME=/dev/null jq .
    case "$1" in jq) jq . ;; *) pid=${pid:-$(jq -r .pid "$1")} ;; esac
    list=$(cat << END
jq . stays, $(jq -r .b "$1") runs
END
    )
    "$1/bin/jq" --version
}

main "$@"
