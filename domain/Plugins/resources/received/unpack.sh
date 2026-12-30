#!/bin/sh
# Unpacks ARCHIVE, the files a machine sent for a check, into the new folder TARGET and prints the report in it. Nothing
# in it is trusted: with a link, a path that leads out of it, more than MAX_BYTES or files its report does not name,
# TARGET stays empty and the result is unavailable, with the reason after it.
set -eu

main() {
    local archive=${ARCHIVE:?} target=${TARGET:?} reason
    mkdir -p "$target"
    WORK=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX")
    trap 'rm -rf "$WORK"' EXIT
    mkdir "$WORK/sent"
    if ! reason=$(unpack "$archive" "$WORK"); then
        refuse "$reason"
        return 0
    fi
    if ! verify_report "$WORK/sent"; then
        refuse 'other files than its report names'
        return 0
    fi
    [ -z "${BASE:-}" ] || lay_base "$BASE" "$target" "$WORK/sent/report"
    cp -R "$WORK/sent/files/." "$target"
    cat "$WORK/sent/report"
}

# Puts the copy the files are laid over in the folder, by links, without what was removed or comes anew. A file that comes
# anew is unlinked first, so writing it never changes the copy it was linked to.
lay_base() {
    local type first second third path
    cp -al "$1/." "$2"
    while IFS='	' read -r type first second third; do
        case $type in
            removed) path=$first ;;
            file) path=$third ;;
            *) continue ;;
        esac
        case /$path/ in
            */../*) continue ;;
        esac
        rm -f "$2/$path"
    done < "$3"
}

# Says why nothing was unpacked.
refuse() {
    printf 'result\tunavailable\t%s\n' "$1"
}

# Unpacks the archive into the work folder, or prints why it does not.
unpack() {
    local limit=${MAX_BYTES:-134217728}
    gzip -dc < "$1" 2> /dev/null | head -c "$((limit + 1))" > "$2/sent.tar"
    if [ "$(wc -c < "$2/sent.tar")" -gt "$limit" ]; then
        echo 'too large'
        return 1
    fi
    if ! is_plain "$2/sent.tar" || ! extract "$2/sent.tar" "$2/sent"; then
        echo 'not only files and folders, or cut off'
        return 1
    fi
    chmod -R u+rwX,go+rX "$2/sent"
}

# Unpacks the archive in the folder, with the owner and the rights of this program.
extract() {
    tar --no-same-owner --no-same-permissions -xf "$1" -C "$2" 2> /dev/null
}

# Whether the archive holds only files and folders, each inside the folder it is unpacked in.
is_plain() {
    local types paths
    types=$(tar --quoting-style=escape -tvf "$1" 2> /dev/null) || return 1
    paths=$(tar --quoting-style=escape -P -tf "$1" 2> /dev/null) || return 1
    ! printf '%s\n' "$types" | grep -qv '^[-d]' || return 1
    ! printf '%s\n' "$paths" | grep -qE '^/|(^|/)\.\.(/|$)' || return 1
}

# Whether the files are exactly those of the report, each with the bytes it names; an empty copy reports none.
verify_report() {
    local tab type hash size path
    tab=$(printf '\t')
    [ -f "$1/report" ] && [ -d "$1/files" ] || return 1
    while IFS="$tab" read -r type hash size path; do
        [ "$type" != file ] || printf '%s  %s\n' "$hash" "$path"
    done < "$1/report" > "$1/sums"
    grep -qx "result${tab}captured" "$1/report" || : > "$1/sums"
    [ "$(find "$1/files" -type f | wc -l)" -eq "$(wc -l < "$1/sums")" ] || return 1
    [ ! -s "$1/sums" ] || (cd "$1/files" && sha256sum -c ../sums > /dev/null 2>&1)
}

main "$@"
