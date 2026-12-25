#!/bin/sh
# Lists what the round of this machine would do now, and changes nothing: the folders of chats, copies of users and sign-ins
# it removes, and the files of older runs that would share one with the run that went on. The functions of the round decide.
#   sh tools/preview-rounds/preview.sh <folder of the chats> <what runs a command where this code reads the journal...>
# such as: ... .journal/localhost/chats docker exec -i <container> php
set -u

ROOT=$(cd "$(dirname "$0")/../.." && pwd)
LARGEST=10

main() {
    local chats names answer work
    [ "$#" -ge 2 ] && [ -d "$1" ] || { sed -n '2,5s/^# *//p' "$0" >&2; exit 2; }
    chats=$(cd "$1" && pwd)
    shift
    work=$(mktemp -d "${TMPDIR:-/tmp}/journal.XXXXXX") || exit 1
    # shellcheck disable=SC2064
    trap "rm -rf -- '$work'" EXIT
    load_round "$chats"
    names=$(print_chat_names "$chats")
    answer=$(printf 'chats=%s&copies=%s' "$names" "$(print_copy_branches)" | "$@" tools/preview-rounds/decide.php) &&
        printf '%s' "$answer" | jq -e '.chats and .agents' > /dev/null || { echo 'The journal gave no answer.' >&2; exit 1; }
    write_folders "$chats" "$names" "$answer" > "$work/folders"
    echo "Nothing is removed. This is what the rounds would take now, at most $CHATS_LIMIT folders of chats every ten minutes."
    print_totals "$work/folders"
    print_largest "$work/folders"
    write_shared_files "$chats" > "$work/shared"
    print_shared_files "$chats" "$work/shared"
    print_sign_ins "$chats"
    print_container_files "$answer"
}

# Reads the functions of the round from the places they have in this repository.
load_round() {
    JOURNAL_SERVER_FOLDER=$(dirname "$1")
    JOURNAL_BUNDLE=$ROOT/resources/terminal
    export JOURNAL_SERVER_FOLDER JOURNAL_BUNDLE
    . "$ROOT/resources/terminal/lib/end-programs.sh"
    . "$ROOT/resources/terminal/lib/copies-folder.sh"
    . "$ROOT/resources/terminal/lib/sweep-containers.sh"
    . "$ROOT/domain/Projects/resources/checkout/lib/copy-state.sh"
    . "$ROOT/resources/terminal/lib/sweep-copies.sh"
    . "$ROOT/resources/terminal/lib/sweep-chats.sh"
    . "$ROOT/resources/terminal/lib/share-sessions.sh"
    . "$ROOT/resources/terminal-drivers/codex/lib/sign-ins/codex.sh"
    PROCESSES=$(list_processes)
    # A list without this script itself is not whole, so the round would do nothing either.
    [ -n "$(parent_of "$PROCESSES" "$$")" ] || { echo 'The programs of this machine cannot be listed.' >&2; exit 1; }
}

# Each folder on a line: its type, its path and the agent: write_folders <folder of the chats> <names> <answer>
write_folders() {
    local folder copy
    list_done_chats "$1" "$2" "$(printf '%s' "$3" | jq -r '.chats[].run')" | while IFS= read -r folder; do
        printf '%s' "$3" | jq -r --arg run "${folder##*/}" --arg folder "$folder" \
            '.chats[] | select(.run == $run) | [.type, $folder, .agent] | @tsv'
    done
    list_left_copies "$1" | while IFS= read -r copy; do
        printf 'copy-of-a-user\t%s\t%s\n' "$copy" "$(basename "$(dirname "$copy")")"
    done
}

# How many folders of each type there are and what they take. Files that two folders share are counted once.
print_totals() {
    local type
    printf '\nFolders: %s, %s MB together\n' "$(grep -c . "$1")" "$(cut -f 2 "$1" | print_size)"
    for type in $(cut -f 1 "$1" | sort -u); do
        printf '  %-20s %5s  %s MB\n' "$type" "$(cut -f 1 "$1" | grep -Fxc "$type")" \
            "$(grep "^$type$(printf '\t')" "$1" | cut -f 2 | print_size)"
    done
}

# How many megabytes the folders on the standard input take together.
print_size() {
    tr '\n' '\0' | xargs -0 du -sk 2> /dev/null | jq -Rn '[inputs | split("\t")[0] | tonumber] | add // 0 | . / 1024 | round'
}

print_largest() {
    local size type folder agent
    printf '\nThe largest %s:\n' "$LARGEST"
    while IFS="$(printf '\t')" read -r type folder agent; do
        printf '%s\t%s\t%s\t%s\n' "$(printf '%s\n' "$folder" | print_size)" "$type" "${folder##*/}" "$agent"
    done < "$1" | sort -rn | head -n "$LARGEST" | while IFS="$(printf '\t')" read -r size type folder agent; do
        printf '  %6s MB  %-20s %s  %s\n' "$size" "$type" "$folder" "$agent"
    done
}

# Each file of an older run that another folder holds as well, with the longer one behind a tab.
write_shared_files() {
    local folder
    list_unshared_chats "$1" | while IFS= read -r folder; do
        list_shared_files "$1" "$folder"
    done
}

# How many of them there are and what they take: print_shared_files <folder of the chats> <list of write_shared_files>
print_shared_files() {
    local size file longer
    [ -s "$2" ] || { printf '\nNo file of an older run is held by another folder as well.\n'; return 0; }
    printf '\nFiles of older runs that another folder holds as well: %s, %s MB together\n' \
        "$(grep -c . "$2")" "$(cut -f 1 "$2" | print_size)"
    while IFS="$(printf '\t')" read -r file longer; do
        printf '%s\t%s\t%s\n' "$(printf '%s\n' "$file" | print_size)" "${file#"$1"/}" "${longer#"$1"/}"
    done < "$2" | sort -rn | head -n "$LARGEST" | while IFS="$(printf '\t')" read -r size file longer; do
        printf '  %6s MB  %s\n             also in %s\n' "$size" "$file" "${longer%%/*}"
    done
}

# What becomes of the sign-ins of Codex. Only how many there are is told, never what they hold.
print_sign_ins() {
    local own folder
    own=$(print_own_sign_in)
    printf '\nSign-ins of Codex in folders of chats that are over:\n'
    list_left_chats "$1" | while IFS= read -r folder; do
        has_sign_in "$folder" || continue
        if ! jq empty "$own" 2> /dev/null; then
            echo 'stay, as the user has none to compare them with'
        elif is_newer_sign_in "$folder/auth.json" "$own"; then
            echo 'newer than that of the user, so they replace that first'
        else
            echo 'removed, as that of the user is as new or of another login'
        fi
    done | sort | uniq -c
}

print_container_files() {
    printf '\nFiles of agents in containers, which the journal itself removes:\n'
    printf '%s' "$1" | jq -r --argjson largest "$LARGEST" '
        "  \(.agents | length) agents, \([.agents[].kilobytes] | add // 0 | . / 1024 | round) MB beside their transcripts",
        (.agents | sort_by(-.kilobytes)[:$largest][] | "  \(.kilobytes / 1024 | round) MB  \(.agent)")'
}

main "$@"
