#!/bin/sh
# Makes each project folder the journal manages itself (project-exports/managed.list: one export id a line, such as a
# repository clone) under the installation's project-checkouts, and lists it among the asked exports to be bound.
set -eu

main() {
    managed=${PROJECT_EXPORTS_MANAGED:-project-exports/managed.list}
    requested=${PROJECT_EXPORTS_LIST:-project-exports/asked.list}
    root=${PROJECT_CHECKOUTS_ROOT:-$(pwd -P)/project-checkouts}
    [ -f "$managed" ] || return 0
    ids=$(read_ids "$managed")
    [ -n "$ids" ] || return 0
    make_root "$root"
    for id in $ids; do
        make_checkout "$root/$id"
        list_checkout "$requested" "$id" "$root/$id"
    done
}

# The list's ids without blanks or comments; an id that is not plain refuses the whole step.
read_ids() {
    local ids
    ids=$(grep -v '^[[:space:]]*$' "$1" | grep -v '^[[:space:]]*#' || true)
    if printf '%s\n' "$ids" | grep -v '^$' | grep -q -v '^[a-z0-9][a-z0-9-]*$'; then
        refuse "$1" 'holds an id that is not plain: use a-z, 0-9 and -'
    fi
    printf '%s\n' "$ids"
}

# The parent is the updater's own and can be passed through but not listed.
make_root() {
    [ ! -L "$1" ] || refuse "$1" 'is a link: the checkouts folder is the installation'"'"'s own'
    mkdir -p "$1"
    chmod 0711 "$1"
}

# A folder already there is kept as it is, so a second run never empties a clone; the contained project manager
# writes into it as its own user.
make_checkout() {
    [ ! -L "$1" ] || refuse "$1" 'is a link: a managed folder is made, never reached through a link'
    [ -d "$1" ] || mkdir "$1"
    chmod 0777 "$1"
}

list_checkout() {
    touch "$1"
    grep -q "^$2 " "$1" || printf '%s %s\n' "$2" "$3" >> "$1"
}

refuse() {
    echo "project-exports: $1 $2" >&2
    exit 1
}

main "$@"
