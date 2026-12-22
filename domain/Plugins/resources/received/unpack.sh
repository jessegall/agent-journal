#!/bin/sh
# Unpacks the files a computer sent for a check, the archive at ARCHIVE, into the new folder TARGET, and prints the
# report that came with them, as capture.sh wrote it there. The archive holds the file report and the folder files, and
# nothing in it is trusted: one with a link, a special file, a full path or a path with .., with more than MAX_BYTES
# unpacked, or with other files than its report names leaves TARGET empty and gives the result unavailable.
set -eu

main() {
    local archive=${ARCHIVE:?} target=${TARGET:?}
    mkdir -p "$target"
    WORK=$(mktemp -d)
    trap 'rm -rf "$WORK"' EXIT
    mkdir "$WORK/sent"
    if ! unpack "$archive" "$WORK" || ! holds_what_it_reports "$WORK/sent"; then
        printf 'result\tunavailable\n'
        return 0
    fi
    cp -R "$WORK/sent/files/." "$target"
    cat "$WORK/sent/report"
}

unpack() {
    local limit=${MAX_BYTES:-134217728}
    gzip -dc < "$1" 2> /dev/null | head -c "$((limit + 1))" > "$2/sent.tar"
    [ "$(wc -c < "$2/sent.tar")" -le "$limit" ] || return 1
    is_plain "$2/sent.tar" || return 1
    tar --no-same-owner --no-same-permissions -xf "$2/sent.tar" -C "$2/sent" 2> /dev/null || return 1
    chmod -R u+rwX,go+rX "$2/sent"
}

# Whether the archive holds only files and folders, each inside the folder it is unpacked in.
is_plain() {
    local kinds paths
    kinds=$(tar --quoting-style=escape -tvf "$1" 2> /dev/null) || return 1
    paths=$(tar --quoting-style=escape -P -tf "$1" 2> /dev/null) || return 1
    ! printf '%s\n' "$kinds" | grep -qv '^[-d]' || return 1
    ! printf '%s\n' "$paths" | grep -qE '^/|(^|/)\.\.(/|$)' || return 1
}

# Whether the files are exactly those of the report, each with the bytes it names; an empty copy reports none.
holds_what_it_reports() {
    local tab
    tab=$(printf '\t')
    [ -f "$1/report" ] && [ -d "$1/files" ] || return 1
    awk -F "$tab" '$1 == "file" { print $2 "  " $4 }' "$1/report" > "$1/sums"
    grep -qx "result${tab}captured" "$1/report" || : > "$1/sums"
    [ "$(find "$1/files" -type f | wc -l)" -eq "$(wc -l < "$1/sums")" ] || return 1
    [ ! -s "$1/sums" ] || (cd "$1/files" && sha256sum -c ../sums > /dev/null 2>&1)
}

main "$@"
