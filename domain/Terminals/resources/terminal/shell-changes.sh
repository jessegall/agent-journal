#!/bin/sh
# Finds the files a shell command of an agent in a terminal changed, and reports them to the journal as a container's scan
# does. Git takes the state of the working folder before and after the command in an index and an object folder of its
# own, so nothing is written in the project's repository. A folder outside the project is never looked at.
#   shell-changes.sh before <hook payload file>
#   shell-changes.sh after <id of the tool call>
#   shell-changes.sh forget <id of the tool call>
set -eu

. "$JOURNAL_BUNDLE/lib/signed-request.sh"

# A command that changed more files than this, such as a checkout of another branch, reports only the first ones.
CHANGES_MOST=64
UNTRACKED_BYTES_MOST=1048576
LEFT_MINUTES=60

ROOT="$JOURNAL_SERVER_FOLDER/shell-changes"

main() {
    command -v git > /dev/null 2>&1 || return 0
    case "$1" in
        before) keep_state_before "$2" ;;
        after) report_changes "$2" ;;
        forget) forget_state "$2" ;;
    esac
}

# Drops what was kept for a command that does not run or only reads. What still writes there finds the folder gone.
forget_state() {
    case "$1" in '' | *[!0-9A-Za-z_-]*) return 0 ;; esac
    ! mv "$ROOT/call-$1" "$ROOT/dropped-$1" 2> /dev/null || rm -rf "$ROOT/dropped-$1"
}

keep_state_before() {
    local call='' cwd='' line='' state folder number=0
    eval "$(jq -r '@sh "call=\(.tool_use_id // "") cwd=\(.cwd // "") line=\(.tool_input.command // "" | tostring)"' "$1")"
    case "$call" in '' | *[!0-9A-Za-z_-]*) return 0 ;; esac
    mkdir -p "$ROOT/objects"
    find "$ROOT" -mindepth 1 -maxdepth 1 -name 'call-*' -mmin "+$LEFT_MINUTES" -exec rm -rf {} +
    state="$ROOT/call-$call"
    mkdir -p "$state"
    list_folders "$cwd" "$line" > "$state/folders"
    while IFS= read -r folder; do
        number=$((number + 1))
        take_tree "$folder" "$state/index-$number" > "$state/tree-$number" || : > "$state/tree-$number"
    done < "$state/folders"
}

# The working folder of the command, and each worktree of the project its line names, as a line often goes there itself:
# list_folders <working folder> <line>
list_folders() {
    local line=$2
    {
        git -C "$1" rev-parse --show-toplevel 2> /dev/null || :
        git -C "$JOURNAL_PROJECT_ROOT" worktree list --porcelain 2> /dev/null | sed -n 's/^worktree //p' |
            while IFS= read -r worktree; do
                case "$line" in *"${worktree#"$JOURNAL_PROJECT_ROOT"/}"*) printf '%s\n' "$worktree" ;; esac
            done
    } | sort -u | while IFS= read -r folder; do
        case "$folder/" in "$JOURNAL_PROJECT_ROOT"/*) printf '%s\n' "$folder" ;; esac
    done
}

# Prints the tree of all files of the folder git would keep, a new file too large to show left out:
# take_tree <folder> <index file>
take_tree() (
    cd "$1" || return 1
    { read -r git_folder && read -r common_folder; } << FOLDERS || return 1
$(git rev-parse --absolute-git-dir --git-common-dir)
FOLDERS
    GIT_ALTERNATE_OBJECT_DIRECTORIES="$(cd "$common_folder" && pwd)/objects"
    [ -f "$2" ] || cp "$git_folder/index" "$2" 2> /dev/null || :
    GIT_INDEX_FILE=$2
    GIT_OBJECT_DIRECTORY=$ROOT/objects
    export GIT_ALTERNATE_OBJECT_DIRECTORIES GIT_INDEX_FILE GIT_OBJECT_DIRECTORY
    # Finding the new files takes longest, so it runs beside the look at the known ones.
    git ls-files -z --others --exclude-standard > "$2.new" 2> /dev/null &
    git add -u . > /dev/null 2>&1 || :
    wait
    # shellcheck disable=SC2016
    [ ! -s "$2.new" ] || UNTRACKED_BYTES_MOST=$UNTRACKED_BYTES_MOST xargs -0 sh -c '
        for file; do
            [ -f "$file" ] && [ "$(wc -c < "$file")" -le "$UNTRACKED_BYTES_MOST" ] && printf "%s\0" "$file"
        done
        :' sh < "$2.new" | git update-index -z --add --stdin > /dev/null 2>&1 || :
    git write-tree
)

# Two commands at once both see what either changed: what one reported is where the other starts from.
report_changes() {
    local state folder last after number=0
    state="$ROOT/call-$1"
    [ -d "$state" ] || return 0
    take_turn
    : > "$state/report"
    while IFS= read -r folder; do
        number=$((number + 1))
        [ -s "$state/tree-$number" ] || continue
        last="$ROOT/last-$(printf '%s' "$folder" | cksum | cut -d ' ' -f 1)"
        [ ! -f "$last" ] || [ ! "$last" -nt "$state/tree-$number" ] || cp "$last" "$state/tree-$number"
        after=$(take_tree "$folder" "$state/index-$number") || continue
        describe_changes "$folder" "$(cat "$state/tree-$number")" "$after" >> "$state/report"
        printf '%s\n' "$after" > "$last"
    done < "$state/folders"
    post_report "$state" "$1" || :
    rm -rf "$state"
    # With no other command under way nothing refers to the kept states any more.
    if [ -z "$(find "$ROOT" -mindepth 1 -maxdepth 1 -name 'call-*')" ]; then rm -rf "$ROOT/objects" "$ROOT"/last-*; fi
    rmdir "$ROOT/turn" 2> /dev/null || :
}

take_turn() {
    local tries=0
    until mkdir "$ROOT/turn" 2> /dev/null; do
        tries=$((tries + 1))
        [ "$tries" -lt 100 ] || break
        sleep 0.1
    done
}

# Each changed file as a JSON line, as the journal shows it: describe_changes <folder> <tree before> <tree after>
describe_changes() (
    [ "$2" != "$3" ] || return 0
    cd "$1" || return 0
    GIT_ALTERNATE_OBJECT_DIRECTORIES="$(cd "$(git rev-parse --git-common-dir)" && pwd)/objects"
    GIT_OBJECT_DIRECTORY=$ROOT/objects
    export GIT_ALTERNATE_OBJECT_DIRECTORIES GIT_OBJECT_DIRECTORY
    git -c core.quotePath=false diff-tree -r --no-renames --name-status "$2" "$3" | head -n "$CHANGES_MOST" |
        while IFS="$(printf '\t')" read -r status path; do
            case "$status" in A) type=create ;; D) type=delete ;; *) type=update ;; esac
            git diff-tree -r -p -U3 --no-renames --no-ext-diff "$2" "$3" -- "$path" | sed '1,/^@@/d' | grep -v '^@@' |
                grep -v '^\\' | cut -c 1-400 | jq -R -c \
                '{type: (if startswith("+") then "add" elif startswith("-") then "del" else "context" end), text: .[1:]}' |
                jq -s -c --arg path "${1#"$JOURNAL_PROJECT_ROOT"}/$path" --arg type "$type" \
                    '{path: ($path | ltrimstr("/")), type: $type, added: map(select(.type == "add")) | length,
                      removed: map(select(.type == "del")) | length, entries: .[:600]}'
        done
)

post_report() {
    local JOURNAL_ORIGIN_FILE=${JOURNAL_ORIGIN_FILE:-$JOURNAL_SERVER_FOLDER/origin}
    [ -s "$1/report" ] || return 0
    jq -s --arg folder "$JOURNAL_PROJECT_ROOT" --arg call "$2" '{folder: $folder, call: $call, changes: .}' \
        "$1/report" > "$1/report.json"
    report_file_changes "$1/report.json"
}

main "$@"
