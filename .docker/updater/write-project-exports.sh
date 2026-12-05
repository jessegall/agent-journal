#!/bin/sh
# Checks the installation's project exports (project-exports/asked.list: one "<id> <host path>" a line) and writes the
# compose override that binds each into the agent daemon. Run from the installation folder; a refused export fails it.
set -eu

main() {
    list=${PROJECT_EXPORTS_LIST:-project-exports/asked.list}
    override=${PROJECT_EXPORTS_OVERRIDE:-compose.exports.yaml}
    templates=.docker/updater/templates
    probe_image=${PROJECT_EXPORTS_PROBE_IMAGE:-$(read_project_name)-app}
    . scripts/lib/templates.sh

    exports=$(read_exports)
    check_ids "$exports"
    check_sources "$exports"
    check_overlaps "$exports"
    check_mounts "$exports"
    write_override "$exports"
}

# The list's lines without blanks or comments: the id, a space, then the path.
read_exports() {
    [ -f "$list" ] || return 0
    grep -v '^[[:space:]]*$' "$list" | grep -v '^[[:space:]]*#' || true
}

check_ids() {
    local ids
    ids=$(printf '%s\n' "$1" | sed -n 's/^\([^ ]*\) .*/\1/p')
    printf '%s\n' "$ids" | grep -v '^$' | grep -v '^[a-z0-9][a-z0-9-]*$' | refuse_each 'is no export id: use a-z, 0-9 and -'
    printf '%s\n' "$ids" | grep -v '^$' | sort | uniq -d | refuse_each 'is listed twice'
}

check_sources() {
    local line
    printf '%s\n' "$1" | while IFS= read -r line; do
        [ -z "$line" ] || check_source "${line#* }"
    done
}

# A source is an existing real directory, reached through no symbolic link, and none of the machine's own folders.
check_source() {
    local path=$1
    case "$path" in /*) ;; *) refuse "$path" 'is not an absolute path' ;; esac
    case "$path" in
        /|/home|/Users|/root|/etc|/etc/*|/proc|/proc/*|/sys|/sys/*|/dev|/dev/*|/run|/run/*|/var/run|/var/run/*|/var/lib/docker|/var/lib/docker/*)
            refuse "$path" 'is a folder of the machine itself' ;;
    esac
    [ "$path" != "${HOME:-}" ] || refuse "$path" 'is a whole home folder: export one project inside it'
    check_protected "$path"
    if [ -e "$path" ]; then
        check_seen_source "$path"
    else
        check_hidden_source "$path" || refuse "$path" 'is missing: restore it, the daemon gets no empty folder in its place'
    fi
}

# The installation and the host's own logins and keys are never handed to agents, nor a folder that holds them; a
# clone the journal keeps in the installation's project-checkouts is the one folder inside it an agent may see.
check_protected() {
    local protected
    is_kept_clone "$1" && return 0
    list_protected_folders | while IFS= read -r protected; do
        case "$1/" in "$protected"/*) refuse "$1" "lies inside $protected, which no agent may see" ;; esac
        case "$protected/" in "$1"/*) refuse "$1" "holds $protected, which no agent may see" ;; esac
    done
}

is_kept_clone() {
    [ -n "${JOURNAL_ROOT:-}" ] || return 1
    case "$1" in "$JOURNAL_ROOT"/project-checkouts/*/* | *'/../'* | *'/..') return 1 ;; "$JOURNAL_ROOT"/project-checkouts/?*) return 0 ;; esac
    return 1
}

list_protected_folders() {
    local home=${JOURNAL_HOME:-} folder
    [ -z "${JOURNAL_ROOT:-}" ] || echo "$JOURNAL_ROOT"
    [ -n "$home" ] || return 0
    for folder in .config/gh .ssh .docker .gnupg .aws .kube Library/Keychains Library/LaunchAgents; do
        echo "$home/$folder"
    done
}

check_seen_source() {
    [ -d "$1" ] || refuse "$1" 'is missing: restore it, the daemon gets no empty folder in its place'
    [ "$(cd "$1" && pwd -P)" = "$1" ] || refuse "$1" 'reaches its folder through a symbolic link'
}

# The updater's container sees no folder of the machine, so Docker, which binds the folder, checks it in a throwaway
# container: a directory there, holding no other mounted filesystem. A bind of a missing source fails, never makes one.
check_hidden_source() {
    docker run --rm --mount "type=bind,source=$1,target=/check,readonly" --entrypoint sh "$probe_image" \
        -c 'test -d /check && ! mount | grep -q " on /check/"' >/dev/null 2>&1
}

read_project_name() {
    sed -n 's/^COMPOSE_PROJECT_NAME=//p' .env 2>/dev/null | tail -n 1
}

# One export may not hold another: each project is exported on its own.
check_overlaps() {
    local paths first second
    paths=$(printf '%s\n' "$1" | sed -n 's/^[^ ]* //p')
    printf '%s\n' "$paths" | grep -v '^$' | sort | uniq -d | refuse_each 'is listed under two names'
    printf '%s\n' "$paths" | while IFS= read -r first; do
        printf '%s\n' "$paths" | while IFS= read -r second; do
            case "$second" in "$first"/*) refuse "$second" "lies inside the export $first" ;; esac
        done
    done
}

# A source holding another mounted filesystem would hand the daemon that filesystem too.
check_mounts() {
    local paths path mounted
    paths=$(printf '%s\n' "$1" | sed -n 's/^[^ ]* //p')
    mounted=$(mount | sed -n 's/^.* on \(.*\) \((\|type \).*/\1/p')
    printf '%s\n' "$paths" | while IFS= read -r path; do
        [ -n "$path" ] || continue
        if printf '%s\n' "$mounted" | grep -F -q -- "$path/"; then
            refuse "$path" 'holds another mounted filesystem'
        fi
    done
}

write_override() {
    if [ -z "$1" ]; then
        cp "$templates/project-exports-none.yaml" "$override"
        return 0
    fi
    { cat "$templates/project-exports.yaml"; write_binds "$1"; } > "$override"
}

# Each export's bind, its path quoted as YAML quotes a single-quoted string.
write_binds() {
    local line source
    printf '%s\n' "$1" | while IFS= read -r line; do
        source=$(printf '%s' "${line#* }" | sed "s/'/''/g")
        fill_template "$templates/project-export-bind.yaml" "id=${line%% *}" "source=$source"
    done
}

refuse() {
    echo "The project export $1 $2." >&2
    exit 1
}

refuse_each() {
    local value
    while IFS= read -r value; do
        refuse "$value" "$1"
    done
}

main "$@"
