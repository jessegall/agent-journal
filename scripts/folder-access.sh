#!/bin/sh
# Gives the agents' Docker the folders the journal asked for, or takes them away, once no agent runs, and links each
# folder the owner says yes to. What is given stands in .update/folders, which no container mounts, and the journal reads
# copies in its reports. Run it in the installation:
#   ./scripts/folder-access.sh
set -eu

main() {
    local folder
    umask 077
    folder=$(find_installation_folder "$0")
    cd "$folder"
    load_libraries
    prepare_folder_state
    set_earlier_folders_aside
    ! is_interactive || claim_earlier
    claim_requests
    has_claimed || { print_text access.none_waiting; exit 0; }
    while has_claimed; do
        settle_requests "$folder"
        claim_requests
    done
    print_text access.given
}

# Whether somebody answers the questions: a terminal, or a test that gives the answers as input.
is_interactive() {
    [ -t 0 ] || [ -n "${JOURNAL_FOLDER_ANSWERS_AS_INPUT:-}" ]
}

# Gives and takes the folders as they are asked for once no agent runs.
settle_requests() {
    local bound wanted
    bound=$(read_bound)
    if [ "$(plan_folders "$1" "$bound")" != "$bound" ]; then
        wait_for_idle_agents "$1" "$bound"
        claim_requests
    fi
    confirm_claimed
    wanted=$(plan_folders "$1" "$bound")
    [ "$wanted" = "$bound" ] || apply_folders "$wanted"
    link_confirmed "$wanted"
    write_receipts "$wanted"
}

# Whether a yes to a folder links it too: somebody answers, and the folders are on the user's own machine.
links_folders() {
    is_interactive && [ "$(read_setting JOURNAL_ON_SERVER)" != yes ]
}

# Links each folder that was asked for and is now given, before the journal hears of it: link_confirmed <folders given>
link_confirmed() {
    local file line grant
    links_folders || return 0
    for file in "$STATE"/claimed/*; do
        [ -f "$file" ] && IFS= read -r line < "$file" || continue
        [ "${line%% *}" = give ] || continue
        grant=$(print_claimed_grant "$line")
        printf '%s\n' "$1" | grep -q "^$grant " || continue
        link_folder "$grant" "$(print_claimed_path "$line")"
    done
}

# Runs the journal's link script in the folder; the script holds a one-time code, so it goes to sh and to no file:
# link_folder <grant> <path>
link_folder() {
    local script
    if ! script=$(docker compose exec -T app php artisan journal:folder-link-script "$1" < /dev/null); then
        print_text access.not_linked folder "$2" >&2
        return 0
    fi
    if [ -n "$script" ] && ! (cd "$2" && printf '%s\n' "$script" | JOURNAL_LINK_CONFIRMED=yes sh); then
        print_text access.not_linked folder "$2" >&2
        return 0
    fi
    say_how_it_works "$2"
}

# The line that starts a chat in a linked folder, with the folder's own command where the shell finds no journal of ours.
say_how_it_works() {
    local command=journal found
    [ -f "$1/.journal/journal" ] || return 0
    found=$(command -v journal) && grep -q 'Journal project launcher' "$found" 2> /dev/null || command='sh .journal/journal'
    print_text access.works folder "$(quote_for_shell "$1")" command "$command"
}

quote_for_shell() {
    printf "'%s'" "$(printf '%s' "$1" | sed "s/'/'\\\\''/g")"
}

# Claims the folders an earlier release gave, to be asked about again; a newer request for one stays in its place.
claim_earlier() {
    local file grant
    for file in "$STATE"/earlier/*; do
        [ -f "$file" ] || continue
        grant=${file##*/}
        [ -e "$STATE/claimed/$grant" ] || { cp "$file" "$STATE/claimed/$grant"; publish "claimed.$grant" "$file"; }
    done
}

# Takes each request out of the folder the journal writes in, "request.<grant>", before reading it.
claim_requests() {
    local file
    for file in project-exports/request.*; do
        [ -e "$file" ] || [ -L "$file" ] || continue
        claim_request "${file#project-exports/request.}" "$file"
    done
}

claim_request() {
    local holder line
    if ! is_grant "$1"; then
        rm -f -- "$2" 2> /dev/null || :
        return 0
    fi
    holder=$(mktemp -d "$STATE/taken.XXXXXX") || return 0
    if mv -f -- "$2" "$holder/request" 2> /dev/null; then
        if line=$(read_folder_line "$holder/request") && is_folder_request "$line" "$1"; then
            printf '%s\n' "$line" > "$holder/line"
            mv -f "$holder/line" "$STATE/claimed/$1"
            publish "claimed.$1" "$STATE/claimed/$1"
        fi
        rm -f -- "$holder/request" "$holder/line" 2> /dev/null || rmdir "$holder/request" 2> /dev/null || :
    fi
    rmdir "$holder" 2> /dev/null || :
}

# The one line of a plain file, never of a link.
read_folder_line() {
    local text newline='
'
    [ -f "$1" ] && [ ! -L "$1" ] || return 1
    text=$(head -c 4096 -- "$1" && printf x) || return 1
    text=${text%x}
    text=${text%"$newline"}
    case $text in *"$newline"*) return 1 ;; esac
    printf '%s\n' "$text"
}

# Whether the line asks to give or take the folder of the grant: is_folder_request <line> <grant>
is_folder_request() {
    case $1 in
        "give $2 /"* | "take $2") return 0 ;;
    esac
    return 1
}

has_claimed() {
    local file
    for file in "$STATE"/claimed/*; do
        [ ! -f "$file" ] || return 0
    done
    return 1
}

# The grant of a claimed line, "give <grant> <path>", "take <grant>" or "decline <grant> <path>".
print_claimed_grant() {
    local rest=${1#* }
    printf '%s' "${rest%% *}"
}

# The folder of a claimed line that names one.
print_claimed_path() {
    local rest=${1#* }
    printf '%s' "${rest#* }"
}

# Names each folder that is asked for, and asks about it in a terminal; one the user does not want is refused. The folder
# given is the very text that was asked about.
confirm_claimed() {
    local file line path
    for file in "$STATE"/claimed/*; do
        [ -f "$file" ] && IFS= read -r line < "$file" || continue
        [ "${line%% *}" = give ] || continue
        path=$(print_claimed_path "$line")
        print_text access.wanted folder "$path"
        is_interactive || continue
        confirm_folder || printf 'decline %s %s\n' "$(print_claimed_grant "$line")" "$path" > "$file"
    done
}

# Whether the user answers the question on the screen with yes.
confirm_folder() {
    local reply question=access.confirm
    ! links_folders || question=access.confirm_link
    printf '%s ' "$(print_text "$question")"
    read -r reply || return 1
    case "$reply" in [yY]*) return 0 ;; esac
    return 1
}

find_installation_folder() {
    (cd "$(dirname "$1")/.." && pwd)
}

load_libraries() {
    local library
    for library in settings folder-access; do
        # shellcheck disable=SC1090
        . "scripts/lib/$library.sh"
    done
    # shellcheck disable=SC1091
    . resources/terminal/lib/texts.sh
}

# The folders given so far, one "<grant> <identity> <path>" a line.
read_bound() {
    [ ! -f "$STATE/bound.list" ] || cat "$STATE/bound.list"
}

# The folders the agents' Docker is to have once the claimed requests are settled; a refused one is written down with why.
plan_folders() {
    local installation=$1 file line action grant path reason
    : > "$STATE/refusals"
    printf '%s\n' "$2" | sed '/^$/d' > "$STATE/wanted"
    for file in "$STATE"/claimed/*; do
        [ -f "$file" ] && IFS= read -r line < "$file" || continue
        action=${line%% *}
        grant=$(print_claimed_grant "$line")
        path=$(print_claimed_path "$line")
        drop_wanted "$grant"
        [ "$action" != decline ] || printf '%s %s\n' "$grant" "$(print_text access.declined)" >> "$STATE/refusals"
        [ "$action" = give ] || continue
        if reason=$(require_shareable_folder "$path" "$installation" && require_separate_folder "$path"); then
            printf '%s %s %s\n' "$grant" "$(read_file_identity "$path")" "$path" >> "$STATE/wanted"
        else
            printf '%s %s\n' "$grant" "$reason" >> "$STATE/refusals"
        fi
    done
    cat "$STATE/wanted"
}

# Takes the line of a grant out of the folders wanted.
drop_wanted() {
    local line
    while IFS= read -r line; do
        case $line in
            "$1 "*) ;;
            *) printf '%s\n' "$line" ;;
        esac
    done < "$STATE/wanted" > "$STATE/wanted.next"
    mv -f "$STATE/wanted.next" "$STATE/wanted"
}

# Fails with why for a folder inside or around one the agents already have: an agent could put a link in place of the inner
# one, and the server would follow it at the next start.
require_separate_folder() {
    local held
    { read_setting JOURNAL_PROJECTS_FOLDER; cut -d ' ' -f 3- "$STATE/wanted"; } | while IFS= read -r held; do
        [ -n "$held" ] && [ "$held" != "$1" ] && overlap_folders "$1" "$held" || continue
        print_text access.nested folder "$held"
        return 1
    done
}

# Waits until no agent's container runs in the agents' Docker, or until a request made meanwhile leaves nothing to change:
# wait_for_idle_agents <installation> <folders given>
wait_for_idle_agents() {
    local tries=0
    until is_idle; do
        claim_requests
        [ "$(plan_folders "$1" "$2")" != "$2" ] || return 0
        [ "$tries" -lt "${JOURNAL_FOLDER_WAIT_TRIES:-120}" ] || { print_text access.agents_run >&2; exit 3; }
        printf 'waiting\n' > "$STATE/status"
        publish status "$STATE/status"
        print_text access.waiting
        sleep "${JOURNAL_FOLDER_WAIT_SECONDS:-5}"
        tries=$((tries + 1))
    done
}

# Whether no agent's container runs: the agents' Docker says so, or does not run itself. One that cannot say is not idle.
is_idle() {
    local service containers
    service=$(docker compose ps -q --status running agent-docker) || return 1
    [ -n "$service" ] || return 0
    containers=$(docker compose exec -T agent-docker docker ps -q) || return 1
    [ -z "$containers" ]
}

# Writes the folders into the compose file of the agents' Docker and restarts it; when Docker refuses, the folders it had stay.
apply_folders() {
    [ ! -f "$STATE/compose.folders.yaml" ] || cp "$STATE/compose.folders.yaml" "$STATE/compose.folders.before"
    write_compose_file "$1" > "$STATE/compose.folders.next"
    mv -f "$STATE/compose.folders.next" "$STATE/compose.folders.yaml"
    add_compose_file "$STATE/compose.folders.yaml"
    if ! docker compose up -d --no-deps --wait agent-docker > "$STATE/restart" 2>&1; then
        restore_folders
        refuse_given "$(print_text access.refused_mac)"
        publish refusal.txt "$STATE/refusals"
        print_text access.refused >&2
        exit 1
    fi
    verify_mounts "$1"
}

# The compose file that gives the agents' Docker each folder at /srv/journal/project-exports/<grant>, and never makes one.
# A dollar sign is doubled, which Compose reads as the sign itself.
write_compose_file() {
    local grant identity path
    printf '# %s\n' "$(print_text access.file_header)"
    printf 'services:\n    agent-docker:\n'
    if [ -z "$1" ]; then
        printf '        volumes: []\n'
        return 0
    fi
    printf '        volumes:\n'
    printf '%s\n' "$1" | while read -r grant identity path; do
        printf '            - type: bind\n              source: "%s"\n              target: /srv/journal/project-exports/%s\n' \
            "$(printf '%s' "$path" | sed 's/\$/$$/g')" "$grant"
        printf '              bind:\n                  create_host_path: false\n'
    done
}

# Puts back the folders the agents' Docker had, and starts it with them.
restore_folders() {
    if [ -f "$STATE/compose.folders.before" ]; then
        mv -f "$STATE/compose.folders.before" "$STATE/compose.folders.yaml"
    else
        write_compose_file '' > "$STATE/compose.folders.yaml"
    fi
    docker compose up -d --no-deps --wait agent-docker > /dev/null 2>&1 || true
}

# Each folder now given shows inside the agents' Docker at its place.
verify_mounts() {
    local grant identity path
    printf '%s\n' "$1" | sed '/^$/d' | while read -r grant identity path; do
        docker compose exec -T agent-docker test -d "/srv/journal/project-exports/$grant" ||
            { print_text access.not_shown grant "$grant" >&2; exit 1; }
    done
}

# Writes why each claimed folder that was to be given was not: refuse_given <why>
refuse_given() {
    local file line
    for file in "$STATE"/claimed/*; do
        [ -f "$file" ] && IFS= read -r line < "$file" || continue
        [ "${line%% *}" != give ] || printf '%s %s\n' "$(print_claimed_grant "$line")" "$1" >> "$STATE/refusals"
    done
}

# Writes the given folders down, gives the journal its copies, and forgets the requests that are settled.
write_receipts() {
    printf '%s\n' "$1" | sed '/^$/d' > "$STATE/bound.next"
    mv -f "$STATE/bound.next" "$STATE/bound.list"
    publish bound.list "$STATE/bound.list"
    publish refusal.txt "$STATE/refusals"
    clear_claimed
}

clear_claimed() {
    local file grant
    for file in "$STATE"/claimed/*; do
        [ -f "$file" ] || continue
        grant=${file##*/}
        rm -f -- "$file" "$STATE/earlier/$grant" "$REPORTS/claimed.$grant"
    done
    publish_unconfirmed
    rm -f "$STATE/wanted" "$STATE/refusals" "$STATE/status" "$STATE/restart" "$STATE/compose.folders.before" "$REPORTS/status"
}

main "$@"