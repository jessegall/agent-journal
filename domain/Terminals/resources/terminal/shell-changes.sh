#!/bin/sh
# Sends the journal the files a shell command of an agent in a terminal changed, as a container's scan does. Git writes
# nothing in the project's repository, and a folder outside the project is never looked at.
#
# A look at all files takes long in a large project, so a command waits for one only when there was none before. How the
# files were after the last command is how they are before the next one; what others changed in between has an older time.
#   shell-changes.sh before <hook payload file>
#   shell-changes.sh after <id of the tool call>
#   shell-changes.sh forget <id of the tool call>
#   shell-changes.sh renew <hook payload file>    after a tool of the agent that writes files itself
set -eu

. "$JOURNAL_BUNDLE/lib/signed-request.sh"

# A command that changed more files than this, such as a checkout of another branch, reports only the first ones.
CHANGES_MOST=64
UNTRACKED_BYTES_MOST=1048576
LEFT_MINUTES=60
# Past this many kept files the next look starts afresh, so what is kept never grows without end.
KEPT_FILES_MOST=5000

ROOT="$JOURNAL_SERVER_FOLDER/shell-changes"

main() {
    command -v git > /dev/null 2>&1 || return 0
    case "$1" in
        before) keep_state_before "$2" ;;
        after) send_changes "$2" ;;
        forget) forget_state "$2" ;;
        renew) renew_kept "$2" ;;
    esac
}

# Drops what was kept for a command that does not run or only reads. What still writes there finds the folder gone.
forget_state() {
    case "$1" in '' | *[!0-9A-Za-z_-]*) return 0 ;; esac
    ! mv "$ROOT/call-$1" "$ROOT/dropped-$1" 2> /dev/null || rm -rf "$ROOT/dropped-$1"
}

keep_state_before() {
    local call='' cwd='' line='' state folder kept number=0
    eval "$(jq -r '@sh "call=\(.tool_use_id // "") cwd=\(.cwd // "") line=\(.tool_input.command // "" | tostring)"' "$1")"
    case "$call" in '' | *[!0-9A-Za-z_-]*) return 0 ;; esac
    state="$ROOT/call-$call"
    mkdir -p "$state"
    # Whatever changes from here on may be of this command.
    : > "$state/start"
    clear_old_states
    list_folders "$cwd" "$line" > "$state/folders"
    while IFS= read -r folder; do
        number=$((number + 1))
        kept=$(name_kept "$folder")
        [ -s "$kept/tree" ] || look_afresh "$folder" "$kept"
        cp "$kept/tree" "$state/tree-$number" 2> /dev/null || : > "$state/tree-$number"
    done < "$state/folders"
}

# Removes the states of commands whose end never came, and all that is kept once no command used it for long.
clear_old_states() {
    find "$ROOT" -mindepth 1 -maxdepth 1 -name 'call-*' -mmin "+$LEFT_MINUTES" -exec rm -rf {} +
    if [ -n "$(find "$ROOT/used" -mmin "+$LEFT_MINUTES" 2> /dev/null)" ]; then drop_kept; fi
    mkdir -p "$ROOT/objects"
    : > "$ROOT/used"
}

# Where the last look at the folder is kept.
name_kept() {
    printf '%s/kept-%s\n' "$ROOT" "$(printf '%s' "$1" | cksum | cut -d ' ' -f 1)"
}

drop_kept() {
    rm -rf "$ROOT/objects" "$ROOT"/kept-*
}

# Looks at the folder and keeps what it finds: look_afresh <folder> <where it is kept>
look_afresh() {
    local tree=''
    wait_for_turn
    mkdir -p "$2" "$ROOT/objects"
    tree=$(take_tree "$1" "$2/git") || tree=''
    [ -z "$tree" ] || printf '%s\n' "$tree" > "$2/tree"
    end_turn
}

# Looks anew after a tool that wrote files itself, so the next command does not show those again. While a command runs
# nothing is kept: what that changes would never be reported.
renew_kept() {
    local cwd folder kept tree
    [ -d "$ROOT/objects" ] || return 0
    cwd=$(jq -r '.cwd // ""' "$1")
    list_folders "$cwd" '' | while IFS= read -r folder; do
        kept=$(name_kept "$folder")
        [ -s "$kept/tree" ] && ! runs_command || continue
        wait_for_turn
        tree=$(take_tree "$folder" "$kept/git") || tree=''
        [ -z "$tree" ] || runs_command || printf '%s\n' "$tree" > "$kept/tree"
        end_turn
    done
}

runs_command() {
    [ -n "$(find "$ROOT" -mindepth 1 -maxdepth 1 -name 'call-*')" ]
}

# The working folder of the command, and each worktree of the project its line names, as a line often goes there itself:
# list_folders <working folder> <line>
list_folders() {
    local line=$2 worktree folder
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
# take_tree <folder> <git folder made for it>
take_tree() (
    cd "$1" || return 1
    [ -f "$2/config" ] || make_git_folder "$2" || return 1
    # Finding the new files takes longest, so it runs beside the look at the known ones.
    git_here "$2" ls-files -z --others --exclude-standard > "$2/new" 2> /dev/null &
    git_here "$2" add -u . > /dev/null 2>&1 || :
    wait
    # shellcheck disable=SC2016
    [ ! -s "$2/new" ] || UNTRACKED_BYTES_MOST=$UNTRACKED_BYTES_MOST xargs -0 sh -c '
        for file; do
            [ -f "$file" ] && [ "$(wc -c < "$file")" -le "$UNTRACKED_BYTES_MOST" ] && printf "%s\0" "$file"
        done
        :' sh < "$2/new" | git_here "$2" update-index -z --add --stdin > /dev/null 2>&1 || :
    git_here "$2" write-tree
)

# Git on the files of this folder, with what stands in the Git folder: git_here <git folder> <what git takes...>
git_here() {
    local made=$1
    shift
    git --git-dir="$made" --work-tree=. "$@"
}

# An agent may have written the settings of the project, and a filter or a watcher in them is a program that would start
# here. So Git gets a folder with the few settings that say how files stand on disk: make_git_folder <new folder>
make_git_folder() {
    local folder common format
    { read -r folder && read -r common && read -r format; } << FOLDERS || return 1
$(git rev-parse --absolute-git-dir --git-common-dir --show-object-format)
FOLDERS
    common=$(cd "$common" && pwd) && mkdir -p "$1/refs" "$1/info" "$ROOT/objects/info" || return 1
    ln -s "$ROOT/objects" "$1/objects"
    grep -Fqx -e "$common/objects" "$ROOT/objects/info/alternates" 2> /dev/null ||
        printf '%s\n' "$common/objects" >> "$ROOT/objects/info/alternates"
    printf 'ref: refs/heads/none\n' > "$1/HEAD"
    cp "$common/info/exclude" "$1/info/exclude" 2> /dev/null || :
    print_file_settings "$format" > "$1/config"
    ! cp "$folder/index" "$1/index" 2> /dev/null || drop_repositories "$1"
}

print_file_settings() {
    printf '[core]\n\trepositoryFormatVersion = 1\n[extensions]\n\tobjectFormat = %s\n[core]\n' "$1"
    git config --get-regexp '^core\.(filemode|symlinks|ignorecase|precomposeunicode|autocrlf|eol)$' |
        sed -nE 's/^core\.([a-z]+) (true|false|input|lf|crlf|native)$/\1 = \2/p'
}

# Git would look inside a repository in the folder with the settings of that one, so the index names none.
drop_repositories() {
    local tab
    tab=$(printf '\t')
    git_here "$1" ls-files --stage > "$1/known" && grep -q '^160000 ' "$1/known" || return 0
    git_here "$1" ls-files -z --stage | tr '\0\n' '\n\0' | sed -n "s/^160000 [^$tab]*$tab//p" | tr '\0\n' '\n\0' |
        git_here "$1" update-index -z --force-remove --stdin 2> /dev/null || :
}

# Two commands at once both see what either changed: what one reported is where the other starts from.
send_changes() {
    local state folder kept after number=0
    state="$ROOT/call-$1"
    [ -d "$state" ] || return 0
    wait_for_turn
    : > "$state/report"
    while IFS= read -r folder; do
        number=$((number + 1))
        [ -s "$state/tree-$number" ] || continue
        kept=$(name_kept "$folder")
        [ ! "$kept/tree" -nt "$state/tree-$number" ] || cp "$kept/tree" "$state/tree-$number"
        after=$(take_tree "$folder" "$kept/git") || continue
        describe_changes "$folder" "$(cat "$state/tree-$number")" "$after" "$kept/git" "$state" >> "$state/report"
        printf '%s\n' "$after" > "$kept/tree"
    done < "$state/folders"
    post_report "$state" "$1" || :
    rm -rf "$state"
    runs_command || [ "$(find "$ROOT/objects" -type f | wc -l)" -le "$KEPT_FILES_MOST" ] || drop_kept
    end_turn
}

wait_for_turn() {
    local tries=0
    until mkdir "$ROOT/turn" 2> /dev/null; do
        tries=$((tries + 1))
        [ "$tries" -lt 100 ] || break
        sleep 0.1
    done
}

end_turn() {
    rmdir "$ROOT/turn" 2> /dev/null || :
}

# The lines <status> <tab> <path> of the files that changed since the command started, by the time the file system gave
# them: a time a command cannot set itself. A file that is gone counts when something changed in the folder it was in:
#   print_changed_since <state of the command> < lines
print_changed_since() {
    local names="$1/names" tab emptied path newline='
'
    tab=$(printf '\t')
    cat > "$names"
    # shellcheck disable=SC2016
    cut -f 2- "$names" | sed 's|^|./|' | tr '\n' '\0' |
        xargs -0 sh -c 'find "$@" -prune -newercm "$0" 2> /dev/null; :' "$1/start" | sed 's|^\./||' > "$1/touched"
    emptied=$(grep '^D' "$names" | cut -f 2- | sed 's|[^/]*$||; s|^|./|' | sort -u | print_changed_folders "$1/start")
    {
        sed "s/^/A$tab/" "$1/touched"
        sed "s/^/M$tab/" "$1/touched"
        sed "s/^/T$tab/" "$1/touched"
        grep '^D' "$names" | cut -f 2- | while IFS= read -r path; do
            case "$newline$emptied$newline" in
                *"$newline./${path%"${path##*/}"}$newline"*) printf 'D\t%s\n' "$path" ;;
            esac
        done
    } > "$1/wanted"
    grep -Fx -f "$1/wanted" "$names" || :
}

# The folders of the lines in which something came or went since the command started; of one that is gone, the nearest
# folder above it says so: print_changed_folders <file made at the start> < lines
print_changed_folders() {
    local folder nearest
    while IFS= read -r folder; do
        nearest=${folder%/}
        while [ ! -d "$nearest" ]; do nearest=$(dirname "$nearest"); done
        [ -z "$(find "$nearest" -prune -newer "$1")" ] || printf '%s\n' "$folder"
    done
}

# Each file the command changed as a JSON line, as the journal shows it:
# describe_changes <folder> <tree before> <tree after> <git folder made for it> <state of the command>
describe_changes() (
    local status path type
    [ "$2" != "$3" ] || return 0
    cd "$1" || return 0
    git_here "$4" -c core.quotePath=false diff-tree -r --no-renames --name-status "$2" "$3" |
        print_changed_since "$5" | head -n "$CHANGES_MOST" |
        while IFS="$(printf '\t')" read -r status path; do
            case "$status" in A) type=create ;; D) type=delete ;; *) type=update ;; esac
            git_here "$4" diff-tree -r -p -U3 --no-renames --no-ext-diff --no-textconv "$2" "$3" -- "$path" |
                sed '1,/^@@/d' | grep -v '^@@' | grep -v '^\\' | cut -c 1-400 | jq -R -c \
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
