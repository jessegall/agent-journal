#!/bin/sh
# Finds the files a tool of an agent changed and sends each with its text before and after to the program that works out
# the lines (rust/file-edits). A hook starts it beside itself and waits for none of it:
# journal-file-scan before|after|edited|renew|send [<mark of the tool call>] [<working folder>]
set -eu

. "${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/signed-request.sh"

# A tool that changed more files than this, such as a checkout of another branch, reports only the first ones.
CHANGES_MOST=64
BATCH_FILES_MOST=32
BATCH_BYTES_MOST=8388608
FILE_BYTES_MOST=1048576
# The texts one look keeps, all files together. A file past it is reported by its name alone.
KEPT_BYTES_MOST=268435456
# A folder with more files than this, such as a whole home folder, is not followed.
FILES_MOST=200000
SKIPPED_FOLDERS='node_modules vendor dist venv __pycache__ .journal'
# Past this many files the first look on a Mac copies whole folders at once.
COPIES_MOST=2000
LEFT_MINUTES=60
EDIT_MINUTES=3
UNUSED_MINUTES=10080
OUTBOX_MINUTES=1440
CLEAR_MINUTES=60
# How long a scan waits for its turn, and after how many minutes one that waited is taken for gone.
TURN_SECONDS=120
RENEW_MINUTES=3
# How long Git or a list of files may take, as either can hang.
SECONDS_MOST=60
OUTBOX_KILOBYTES_MOST=32768
TAB=$(printf '\t')
NEWLINE='
'

ROOT="${HOME:?}/.journal-scan"
[ -z "${JOURNAL_SERVER_FOLDER:-}" ] || ROOT="$JOURNAL_SERVER_FOLDER/file-scan"
JOURNAL_ORIGIN_FILE=${JOURNAL_ORIGIN_FILE:-${JOURNAL_SERVER_FOLDER:-/etc/journal}/origin}
MARK=''
CALL=''

main() {
    # Every list is in the order of its bytes, which is what comm and join compare.
    export LC_ALL=C
    unset GIT_DIR GIT_WORK_TREE GIT_INDEX_FILE
    # Where the look waits, as the script that waited for its turn gives it.
    PLACE=${PLACE:-}
    umask 077
    # Reports go with the key of the run that made them, so each run has an outbox of its own. A step that has its turn
    # gets the name from the script that waited for it.
    [ "$1" = looking ] || [ "$1" = sending ] || SENDER=$(print_name_of "${JOURNAL_TOKEN:-}")
    export SENDER
    OUTBOX="$ROOT/outbox-$SENDER"
    [ -d "$OUTBOX" ] || mkdir -p "$OUTBOX"
    case "$1" in
        before)
            claim_look "$1" "$2" || return 0
            in_turn look looking "$@"
            free_place "$2"
            ;;
        edited) in_turn look looking "$@" ;;
        after)
            claim_look "$1" "$2" || return 0
            in_turn look looking "$@"
            free_place "$2"
            # Also when no turn came in time: nobody takes the command for one that still runs.
            forget_call "$2"
            send_reports
            ;;
        renew)
            claim_renewal "$2" || return 0
            in_turn look looking "$@"
            send_reports
            ;;
        # Sends what still waits.
        send) send_reports ;;
        # What a scan does while it has its turn.
        looking)
            leave_place
            FACTS=$(print_facts_option)
            LOOK=$(count_look)
            MARK=$(find_mark_for "$2" "$3") || MARK=''
            CALL=${3##*.}
            export FACTS
            look_for "$2" "$3" "${4:-}"
            ;;
        sending) send_waiting "$2" ;;
    esac
}

# One look at the files, with the arguments the hook gave: look_for before|after|edited|renew ...
look_for() {
    case "$1" in
        # Keeps the texts as they are when a tool starts.
        before)
            [ -z "$MARK" ] || follow_each keep_texts < "$MARK"
            ;;
        # Reports what changed, also without a call.
        after)
            if [ -n "$MARK" ]; then
                follow_each report_changes < "$MARK"
                forget_call "$2"
            else
                jq -n --arg cwd "$3" '{cwd: $cwd}' | follow_each report_changes
            fi
            ;;
        # Keeps the texts the driver reported itself.
        edited)
            [ -n "$MARK" ] || return 0
            follow_each renew_texts < "$MARK"
            rm -f "${MARK:?}"
            ;;
        # Keeps the texts as they are now, and reports nothing.
        renew)
            clear_old_states
            jq -n --arg cwd "$2" '{cwd: $cwd}' | follow_each renew_texts
            ;;
    esac
}

# The file the hook left of a call: find_mark <call or edit>-<session>.<agent>.<id of the call>. On the user's machine
# others change files as well, so only what is newer than this file is of the tool. In a container all that changed is
# of its agent.
find_mark() {
    case "$1" in *[!0-9A-Za-z._-]* | *-) return 1 ;; esac
    [ -f "$ROOT/$1" ] && printf '%s\n' "$ROOT/$1"
}

# The file of the call a look is for, and fails for one without: find_mark_for <step> <mark of the call>
find_mark_for() {
    case "$1" in
        before | after) find_mark "call-$2" ;;
        edited) find_mark "edit-$2" ;;
        *) return 1 ;;
    esac
}

# Runs a step for each folder the tool may have changed: follow_each <step> < call
follow_each() {
    local folders folder state
    folders=$(list_folders)
    [ -n "$folders" ] || return 0
    printf '%s\n' "$folders" > "$ROOT/folders"
    while IFS= read -r folder; do
        state="$ROOT/folder-$(print_name_of "$folder")"
        [ -d "$state/text" ] || mkdir -p "$state/text"
        printf '%s\n' "$folder" > "$state/folder"
        "$1" "$folder" "$state" < /dev/null
    done < "$ROOT/folders"
}

# ----------[ Turns ]----------

# Runs a step of this script while no other scan has the turn with the name, over all agents and folders of the machine.
# The system itself keeps the line and frees the turn however its step ends, so nothing runs for one that waits:
# in_turn <name> <step> [<argument> ...]
in_turn() {
    local turn="$ROOT/$1.turn"
    shift
    if command -v flock > /dev/null 2>&1; then
        flock -w "$TURN_SECONDS" "$turn" sh "$0" "$@" || :
    else
        lockf -k -s -t "$TURN_SECONDS" "$turn" sh "$0" "$@" || :
    fi
}

# Takes the one place to wait for a new look at the folder, and fails when somebody waits there: the look of that one is
# still to come, so it sees all this one would.
claim_renewal() {
    PLACE="$ROOT/renew-$(print_name_of "$1")"
    export PLACE
    take_place
}

# Takes the one place to wait for such a look of this agent at the folders of its call, and fails when an earlier one
# waits there. That one then takes what changed since the first of both tools began: claim_look before|after <mark>
claim_look() {
    local call waiting=''
    call=$(find_mark "call-$2") || return 0
    PLACE="$ROOT/wait-$1-$(print_name_of "$SENDER $(list_folders < "$call")")"
    export PLACE
    if take_place; then
        printf '%s\n' "$call" > "$PLACE/call"
        return 0
    fi
    [ "$1" = after ] || return 1
    [ ! -f "$PLACE/call" ] || IFS= read -r waiting < "$PLACE/call" || :
    [ ! -f "$waiting" ] || [ ! "$call" -ot "$waiting" ] || touch -r "$call" "$waiting"
    forget_call "$2"
    return 1
}

# Forgets the call and its end: forget_call <mark>
forget_call() {
    local call
    call=$(find_mark "call-$1") || return 0
    rm -f "${call:?}" "${ROOT:?}/ended-$1"
}

# Frees the place of a look that got no turn in time, while no later one has it: free_place <mark>
free_place() {
    local waiting=''
    [ -f "$PLACE/call" ] || return 0
    IFS= read -r waiting < "$PLACE/call" || :
    [ "$waiting" != "$ROOT/call-$1" ] || leave_place
}

# Takes the place, also from one that waited so long that it is gone.
take_place() {
    mkdir "$PLACE" 2> /dev/null && return 0
    find "$PLACE" -maxdepth 0 -mmin "+$RENEW_MINUTES" -exec rm -rf {} + 2> /dev/null || :
    mkdir "$PLACE" 2> /dev/null
}

# Frees that place as the look begins, as what changes from here on needs a look of its own.
leave_place() {
    case "$PLACE" in "${ROOT:?}"/renew-?* | "${ROOT:?}"/wait-?*) rm -rf "${PLACE:?}" ;; esac
}

# A short name for a text, the same each time, that can stand in the name of a file: print_name_of <text>
print_name_of() {
    local sum
    sum=$(printf '%s' "$1" | cksum)
    printf '%s\n' "${sum%% *}"
}

# Counts the look and prints its number, by which reports go out in the order they were made.
count_look() {
    local last=0
    [ ! -f "$ROOT/looks" ] || IFS= read -r last < "$ROOT/looks" || :
    printf '%s\n' "$((last + 1))" > "$ROOT/looks"
    printf '%s\n' "$((last + 1))"
}

# ----------[ Folders ]----------

# The folder of the project the tool worked in, and each worktree of the project its command names, as a command often
# goes there itself. On the user's machine none outside the project: list_folders < call
list_folders() {
    local cwd='' line='' top folder
    eval "$(jq -r '@sh "cwd=\(.cwd // "") line=\(.tool_input.command? // "" | tostring)"')"
    cwd=$(real_folder "$cwd") || return 0
    if ! is_shared; then
        find_top "$cwd" / || printf '%s\n' "$cwd"
        return 0
    fi
    top=$(real_folder "$JOURNAL_PROJECT_ROOT") || return 0
    {
        case "$cwd/" in "$top"/*) find_top "$cwd" "$top" || printf '%s\n' "$top" ;; esac
        list_worktrees "$top" | while IFS= read -r folder; do
            case "$line" in *"${folder#"$top"/}"*) printf '%s\n' "$folder" ;; esac
        done
    } | sort -u | while IFS= read -r folder; do
        case "$folder/" in "$top"/*) printf '%s\n' "$folder" ;; esac
    done
}

# Whether others change the same files, as on the user's machine.
is_shared() {
    [ -n "${JOURNAL_SERVER_FOLDER:-}" ]
}

real_folder() {
    [ -n "$1" ] && (cd "$1" 2> /dev/null && pwd -P)
}

# The nearest folder with a repository, from a folder up to its top: find_top <folder> <top>
find_top() {
    local folder="$1"
    while [ -n "$folder" ]; do
        if [ -e "$folder/.git" ]; then
            printf '%s\n' "$folder"
            return 0
        fi
        [ "$folder" != "$2" ] || return 1
        folder=${folder%/*}
    done
    return 1
}

# The worktrees of the repository in the folder, as Git writes them down.
list_worktrees() {
    local git="$1/.git" entry path
    [ ! -f "$git" ] || IFS= read -r git < "$git" || :
    git=${git#gitdir: }
    case "$git" in /*) ;; *) git="$1/$git" ;; esac
    for entry in "${git%/worktrees/*}"/worktrees/*/gitdir; do
        [ -f "$entry" ] && IFS= read -r path < "$entry" || continue
        case "$path" in /*) ;; *) path="${entry%/*}/$path" ;; esac
        path=${path%/.git}
        # Git writes the real path of each, so one that lies elsewhere needs no look at the disk.
        case "$path" in "$1"/*) [ ! -d "$path" ] || printf '%s\n' "$path" ;; esac
    done
}

# Forgets a folder that is gone or that no tool worked in for long, the calls whose end never came, and the reports of
# runs that ended long ago; once an hour.
clear_old_states() {
    local state folder
    [ -z "$(find "$ROOT/cleared" -mmin "-$CLEAR_MINUTES" 2> /dev/null)" ] || return 0
    : > "$ROOT/cleared"
    find "${ROOT:?}" -mindepth 1 -maxdepth 1 \( -name 'call-*' -o -name 'ended-*' -o -name 'edit-*' \) \
        -mmin "+$LEFT_MINUTES" -exec rm -f {} +
    find "${ROOT:?}" -mindepth 2 -maxdepth 3 -type f -path "$ROOT/outbox-*" -mmin "+$OUTBOX_MINUTES" -exec rm -f {} +
    remove_empty_outboxes
    find "${ROOT:?}" -mindepth 2 -maxdepth 2 -path "$ROOT/folder-*/folder" -mmin "+$UNUSED_MINUTES" -exec rm -f {} +
    for state in "$ROOT"/folder-*; do
        [ -d "$state" ] || continue
        if [ ! -f "$state/folder" ] || ! IFS= read -r folder < "$state/folder" || [ ! -d "$folder" ]; then
            remove_state "$state"
        fi
    done
}

# Removes the outboxes that hold no report and were not changed for a day, each with the turn of its sender:
# remove_empty_outboxes
remove_empty_outboxes() {
    local outbox
    find "${ROOT:?}" -mindepth 1 -maxdepth 1 -type d -name 'outbox-*' -empty -mmin "+$OUTBOX_MINUTES" 2> /dev/null |
        while IFS= read -r outbox; do
            rmdir "$outbox" 2> /dev/null || continue
            rm -f "$ROOT/send-${outbox##*/outbox-}.turn"
        done
}

# Removes a folder of the script's own, also one whose copied folders may not be written in; never one outside its root.
remove_state() {
    case "$1" in "${ROOT:?}"/folder-?*) ;; *) return 0 ;; esac
    [ -d "$1" ] || return 0
    open_copies "$1"
    rm -rf "${1:?}" 2> /dev/null || :
}

# Lets the copies in a folder of the script's own be removed: a copy is as closed, or on a Mac as locked, as its file.
open_copies() {
    chmod -R u+rwX "$1" 2> /dev/null || :
    ! command -v chflags > /dev/null 2>&1 || chflags -R nouchg,nouappnd "$1" 2> /dev/null || :
}

# ----------[ Steps ]----------

# Keeps the texts as they are when a tool starts, so what a user changed before it is not of the tool. What the tool
# changed itself before this look stays to be found; at a first look that has no text from before, only a name.
keep_texts() {
    local is_first=yes
    if [ -f "$2/seen" ]; then
        is_shared || return 0
        is_first=no
    fi
    look "$1" "$2" || return 0
    if [ "$is_first" = no ] && runs_tool; then
        cp "$2/changed" "$2/left"
    else
        print_newer "$1" "$2" < "$2/changed" | sort -u > "$2/left"
    fi
    : > "$2/touched"
    settle "$1" "$2"
    [ "$is_first" = no ] || cp "$2/left" "$2/unknown"
}

# Keeps the texts as they are now. What changed while a tool runs may be of that tool, so it stays to be found; not what
# the driver reported itself.
renew_texts() {
    look "$1" "$2" || return 0
    : > "$2/touched"
    : > "$2/left"
    if [ -f "$2/seen" ] && runs_tool; then
        print_edited "$1" "$MARK" | sort -u > "$2/edited"
        comm -23 "$2/changed" "$2/edited" > "$2/left"
    fi
    settle "$1" "$2"
}

# The files the driver reports its tool wrote, as paths in the folder: print_edited <folder> <file of the call, if any>
print_edited() {
    local cwd path
    [ -n "$2" ] || return 0
    cwd=$(jq -r '.cwd // ""' "$2")
    print_written < "$2" | while IFS= read -r path; do
        case "$path" in /*) ;; *) path="$cwd/$path" ;; esac
        path="$(real_folder "${path%/*}")/${path##*/}"
        case "$path" in "$1"/*) printf '%s\n' "${path#"$1"/}" ;; esac
    done
}

# The paths an edit tool names: its own, or those of the patch it takes: print_written < call
print_written() {
    jq -r '.tool_input | (.file_path?, .notebook_path?, (.. | strings
        | scan("(?:^|\n)\\*\\*\\* (?:Add File|Update File|Delete File|Move to): ([^\n]+)") | .[0]))
        | strings | select(contains("\n") | not)'
}

# Writes down what the tool changed, and makes this look the last one.
report_changes() {
    look "$1" "$2" || return 0
    if [ -n "$MARK" ] && { is_shared || [ ! -f "$2/seen" ]; }; then
        print_newer "$1" "$2" < "$2/changed" | sort -u > "$2/touched"
    elif [ -f "$2/seen" ]; then
        cp "$2/changed" "$2/touched"
    else
        : > "$2/touched"
    fi
    print_waiting_edits "$1" | sort -u | comm -13 - "$2/touched" > "$2/reported"
    mv "$2/reported" "$2/touched"
    write_reports "$1" "$2"
    if runs_tool; then comm -23 "$2/changed" "$2/touched" > "$2/left"; else : > "$2/left"; fi
    settle "$1" "$2"
}

# The files of edits the driver reports itself, whose own look has yet to come. A look comes within moments, so that of
# an older edit was cut off.
print_waiting_edits() {
    local mark
    find "$ROOT" -mindepth 1 -maxdepth 1 -name 'edit-*' -mmin "-$EDIT_MINUTES" | while IFS= read -r mark; do
        print_edited "$1" "$mark"
    done
}

# Whether another tool runs that may still change files. One in a copy its agent has alone changes none elsewhere, and is
# named after that: call-copy-<session>.
runs_tool() {
    local mark=${MARK##*/}
    case "$mark" in
        call-copy-* | edit-copy-*)
            mark=${mark%%.*}
            set -- -name "call-${mark#*-}.*"
            ;;
        *) set -- -name 'call-*' ! -name 'call-copy-*' ;;
    esac
    [ -n "$(find "$ROOT" -mindepth 1 -maxdepth 1 "$@" ! -path "${MARK:-$ROOT/none}")" ]
}

# ----------[ Finding ]----------

# Copies what changed since the last look into the folder new, and leaves the files now (all), had and has (before and
# now), changed (paths) and moved (changed while copied). It fails with too many files, or when Git cannot say what the
# project ignores: look <folder> <state>
look() {
    list_files "$1" "$2" > "$2/now" || return 1
    # Nearly always nothing changed, and then nothing is left to do.
    if [ -f "$2/seen" ] && cmp -s "$2/seen" "$2/now"; then
        : > "$2/changed"
        : > "$2/touched"
        : > "$2/left"
        return 1
    fi
    [ "$(wc -l < "$2/now")" -le "$FILES_MOST" ] || return 1
    if [ -f "$2/seen" ]; then
        comm -23 "$2/seen" "$2/now" | sort -t "$TAB" -k 3,3 > "$2/had"
        comm -13 "$2/seen" "$2/now" | sort -t "$TAB" -k 3,3 > "$2/has"
    else
        : > "$2/had"
        sort -t "$TAB" -k 3,3 "$2/now" > "$2/has"
    fi
    cut -f 3 "$2/had" > "$2/had-paths"
    cut -f 3 "$2/has" > "$2/has-paths"
    sort -u "$2/had-paths" "$2/has-paths" > "$2/differs"
    [ -f "$2/ignored" ] || : > "$2/ignored"
    find_ignored "$1" "$2" || return 1
    comm -23 "$2/had-paths" "$2/has-paths" | comm -12 - "$2/ignored" | sort -u - "$2/ignores" > "$2/skipped"
    comm -23 "$2/differs" "$2/skipped" > "$2/changed"
    copy_changed "$1" "$2"
}

# How find prints the size of a file, the time the file system gave its last change, which no program sets itself, and
# its path. Only GNU's own can print them, whatever other programs of GNU a Mac has.
print_facts_option() {
    # The shell of a Mac says where it runs, so there nothing has to be tried.
    case "${OSTYPE:-}" in
        darwin*) ;;
        *)
            if find / -prune -printf '' > /dev/null 2>&1; then
                printf '%s\n' '-printf %s\t%C@\t%p\n'
                return 0
            fi
            ;;
    esac
    printf '%s\n' '-exec /usr/bin/stat -f %z%t%Fc%t%N {} +'
}

# The facts of each file: list_files <folder> <state>. A name with a tab or the end of a line is left out, and so is a
# folder with a repository of its own, which is looked at by itself.
list_files() (
    cd "$1" || return 1
    state=$2
    worktrees=$(list_worktrees "$1")
    is_followed=true
    find_top "$1" / > /dev/null || is_followed=false
    set -- -name "*$TAB*" -o -name "*$NEWLINE*"
    for name in $SKIPPED_FOLDERS; do set -- "$@" -o -name "$name"; done
    # Outside a repository nothing says what belongs to the work, so hidden files are left out.
    [ "$is_followed" = true ] || set -- "$@" -o -name '.?*'
    while IFS= read -r folder; do
        case "$folder" in "$PWD"/*) set -- "$@" -o -path "./${folder#"$PWD"/}" ;; esac
    done << WORKTREES
$worktrees
WORKTREES
    # shellcheck disable=SC2086
    limit find . \( "$@" \) -prune -o \( -name .git -prune -o -type f \) $FACTS > "$state/finding" 2> /dev/null ||
        [ $? -lt 124 ] || return 1
    # A repository inside the folder is not of it, so where there is one its files go once more.
    sed -e "s|$TAB\./|$TAB|" -e "/$TAB\.git\$/d" -e "/\/\.git\$/w $state/repositories" "$state/finding" > "$state/found"
    if [ -s "$state/repositories" ]; then
        sed "s|^[^$TAB]*$TAB[^$TAB]*$TAB\(.*\)/\.git\$|$TAB\1/|" "$state/repositories" > "$state/nested"
        grep -vF -f "$state/nested" "$state/found" | sort
    else
        sort "$state/found"
    fi
)

# Leaves in the file ignores which of the paths that differ the project's own rules leave out, in unsure those that are
# gone and that Git cannot say it of, and in ignoring all it left out up to now: find_ignored <folder> <state>
find_ignored() {
    : > "$2/ignores"
    : > "$2/unsure"
    if find_top "$1" / > /dev/null; then
        can_ask_git || return 1
        ask_git "$1" "$2" < "$2/has-paths" > "$2/ignores" || return 1
        ask_composed "$1" "$2" >> "$2/ignores" || return 1
        comm -23 "$2/had-paths" "$2/has-paths" > "$2/gone"
        ask_git "$1" "$2" < "$2/gone" >> "$2/ignores" || cp "$2/gone" "$2/unsure"
        sort -u -o "$2/ignores" "$2/ignores"
    fi
    comm -23 "$2/ignored" "$2/differs" | sort -u - "$2/ignores" > "$2/ignoring"
}

# Prints which of the paths the project's own rules leave out. Git reads those rules here and nothing else, no file and
# no program, and after ./ no name reads as a pattern: ask_git <folder> <state> < paths
ask_git() {
    local code=0
    sed 's|^|./|' | tr '\n' '\0' > "$2/asked"
    limit git -C "$1" -c safe.directory='*' -c core.fsmonitor=false \
        check-ignore --no-index -z --stdin < "$2/asked" > "$2/said" 2> /dev/null || code=$?
    [ "$code" -le 1 ] || return 1
    tr '\0' '\n' < "$2/said" | sed 's|^\./||'
}

# A Mac may keep an accent apart from its letter, where a rule of the project has them as one, so there Git is asked for
# such a name as one as well: ask_composed <folder> <state>
ask_composed() {
    [ "$(uname)" = Darwin ] && grep '[^ -~]' "$2/has-paths" > "$2/accented" || return 0
    iconv -f UTF-8-MAC -t UTF-8 "$2/accented" > "$2/composed" 2> /dev/null || return 0
    ask_git "$1" "$2" < "$2/composed" | sort -u > "$2/composed-ignores" || return 1
    paste -d "$TAB" "$2/composed" "$2/accented" | sort -t "$TAB" -k 1,1 |
        join -t "$TAB" -1 1 -2 1 -o 1.2 - "$2/composed-ignores"
}

# Runs a program for a minute at most: limit <command...>. A Mac has no timeout, so there a second program sleeps beside
# it that ends it.
limit() {
    local program guard code=0
    if command -v timeout > /dev/null 2>&1; then
        timeout "$SECONDS_MOST" "$@"
        return
    fi
    { "$@" <&3 3<&- & } 3<&0
    program=$!
    end_after "$SECONDS_MOST" "$program" > /dev/null 2>&1 &
    guard=$!
    wait "$program" || code=$?
    kill "$guard" 2> /dev/null || :
    wait "$guard" 2> /dev/null || :
    return "$code"
}

# Ends the program with the id after so many seconds, unless this is ended first: end_after <seconds> <id>
end_after() {
    local nap
    trap 'kill "$nap" 2> /dev/null || :' TERM
    sleep "$1" &
    nap=$!
    wait "$nap" && kill "$2"
}

# Whether there is a Git to ask. On a Mac without the tools of its maker the one in /usr/bin only opens a window that
# offers them.
can_ask_git() {
    local git
    git=$(command -v git) || return 1
    [ "$git" != /usr/bin/git ] || [ ! -x /usr/bin/xcode-select ] || /usr/bin/xcode-select -p > /dev/null 2>&1
}

# Of the paths, those that changed since the tool was to run. One that is gone counts when something changed in the
# folder it was in, or in the nearest one above that is still there: print_newer <folder> <state> < paths
print_newer() (
    cd "$1" || return 0
    cat > "$2/newer"
    # shellcheck disable=SC2016
    sed 's|^|./|' "$2/newer" | tr '\n' '\0' |
        xargs -0 sh -c '[ $# -eq 0 ] || find "$@" -prune -newercm "$0" 2> /dev/null; :' "$MARK" | sed 's|^\./||'
    while IFS= read -r path; do
        [ ! -e "./$path" ] || continue
        nearest="./$path"
        while [ ! -d "$nearest" ]; do nearest=${nearest%/*}; done
        [ -z "$(find "$nearest" -prune -newer "$MARK")" ] || printf '%s\n' "$path"
    done < "$2/newer"
)

# ----------[ Copying ]----------

# Copies the changed files that are text and small enough into the folder new: copy_changed <folder> <state>
copy_changed() {
    local size time path total=0
    remove_copies "$2" new
    mkdir "$2/new"
    join -t "$TAB" -1 3 -2 1 -o 1.1,1.2,1.3 "$2/has" "$2/changed" > "$2/there"
    while IFS=$TAB read -r size time path; do
        [ "$size" -gt 0 ] && [ "$size" -le "$FILE_BYTES_MOST" ] || continue
        total=$((total + size))
        [ "$total" -le "$KEPT_BYTES_MOST" ] || break
        printf './%s\n' "$path"
    done < "$2/there" > "$2/copying"
    copy_files "$1" "$2/new" "$2/copying"
    (
        cd "$2/new" && tr '\n' '\0' < "$2/copying" | xargs -0 grep -IL '' 2> /dev/null | tr '\n' '\0' | xargs -0 rm -f
    ) || :
    find_moved "$1" "$2"
}

# Removes a folder of copies of a state: remove_copies <state> <new or text>
remove_copies() {
    case "$1" in "${ROOT:?}"/folder-?*) ;; *) return 0 ;; esac
    [ -d "$1/$2" ] || return 0
    open_copies "$1/$2"
    rm -rf "${1:?}/${2:?}"
}

# Leaves in the file moved the copied files that are no longer as they were found.
find_moved() {
    # shellcheck disable=SC2016
    (cd "$1" && tr '\n' '\0' < "$2/copying" | xargs -0 sh -c '[ $# -eq 0 ] || find "$@" -prune -type f $FACTS' sh) \
        2> /dev/null | sed "s|$TAB\./|$TAB|" | sort > "$2/still"
    sort "$2/there" | comm -23 - "$2/still" | cut -f 3 | sort > "$2/different"
    sed 's|^\./||' "$2/copying" | sort | comm -12 - "$2/different" > "$2/moved"
}

# Copies files with their folders: copy_files <from> <to> <file with the paths, each after ./>
copy_files() (
    cd "$1" || return 0
    if cp --version > /dev/null 2>&1; then
        tr '\n' '\0' < "$3" | xargs -0 cp -f --parents --reflink=auto -t "$2" 2> /dev/null || :
    elif [ ! -f "$2/../seen" ] && [ "$(wc -l < "$3")" -gt "$COPIES_MOST" ]; then
        clone_whole "$2" "$3"
    else
        sed 's|/[^/]*$||' "$3" | sort -u | tr '\n' '\0' | (cd "$2" && xargs -0 mkdir -p) 2> /dev/null || :
        copy_by_folder "$2" < "$3"
    fi
)

# On a Mac a copy takes no room until one of the two changes, but its programs copy no list of files with their folders.
# So a few files go folder by folder: copy_by_folder <to> < paths
copy_by_folder() {
    local to="$1" folder='' path
    set --
    while IFS= read -r path; do
        if [ "${path%/*}" != "$folder" ] || [ $# -ge 200 ]; then
            [ $# -eq 0 ] || cp -f -c "$@" "$to/$folder/" 2> /dev/null || cp -f "$@" "$to/$folder/" 2> /dev/null || :
            folder=${path%/*}
            set --
        fi
        set -- "$@" "$path"
    done
    [ $# -eq 0 ] || cp -f -c "$@" "$to/$folder/" 2> /dev/null || cp -f "$@" "$to/$folder/" 2> /dev/null || :
}

# And of many files each top folder goes whole into an empty one, without what is not to be kept. Links go first, so
# nothing is ever written or removed through one: clone_whole <to> <file with the paths>
clone_whole() {
    local part
    find_parts "$1/.." "$2" | while IFS= read -r part; do
        case "$part" in */*) mkdir -p "$1/${part%/*}" ;; esac
        cp -Rf -c "./$part" "$1/$part" 2> /dev/null || :
    done
    find "${1:?}" ! -type d ! -type f -exec rm -f {} +
    open_copies "$1"
    (cd "$1" && find . -type f) | sort > "$1/../cloned"
    sort "$2" | comm -23 "$1/../cloned" - | tr '\n' '\0' | (cd "$1" && xargs -0 rm -f)
}

# Prints what to clone: each top folder or file, or its parts where it holds a folder nothing is kept of, such as one
# with worktrees or libraries: find_parts <state> <file with the paths>
find_parts() {
    cut -d / -f 2,3 "$2" | sort -u > "$1/parts"
    cut -d / -f 1 "$1/parts" | sort -u > "$1/tops"
    find . -mindepth 2 -maxdepth 2 -type d | sed 's|^\./||' | sort |
        comm -23 - "$1/parts" | cut -d / -f 1 | sort -u > "$1/split"
    comm -23 "$1/tops" "$1/split"
    sed 's|$|/|' "$1/split" | join -t / -1 1 -2 1 -o 2.1,2.2 - "$1/parts"
}

# Makes this look the last one, and keeps the copies as the texts. A path in the file left stays as it was, so the next
# look finds it again, and so does one that changed while it was copied and is not reported: settle <folder> <state>
settle() {
    comm -23 "$2/moved" "$2/touched" | sort -u - "$2/left" > "$2/stays"
    mv "$2/stays" "$2/left"
    comm -23 "$2/changed" "$2/left" | sed 's|^|./|' > "$2/kept"
    open_copies "$2/new"
    (cd "$2/new" && sed 's|^|./|' "$2/left" | tr '\n' '\0' | xargs -0 rm -f)
    if [ -f "$2/seen" ]; then
        (cd "$2/text" && tr '\n' '\0' < "$2/kept" | xargs -0 rm -f) 2> /dev/null || :
        (cd "$2/new" && find . -type f) > "$2/copying"
        copy_files "$2/new" "$2/text" "$2/copying"
        remove_copies "$2" new
    else
        remove_copies "$2" text
        mv "$2/new" "$2/text"
    fi
    {
        [ ! -f "$2/seen" ] || comm -12 "$2/seen" "$2/now"
        join -t "$TAB" -1 3 -2 1 -v 1 -o 1.1,1.2,1.3 "$2/has" "$2/left"
        join -t "$TAB" -1 3 -2 1 -o 1.1,1.2,1.3 "$2/had" "$2/left"
    } | sort > "$2/next"
    mv "$2/ignoring" "$2/ignored"
    mv "$2/next" "$2/seen"
    [ ! -f "$2/unknown" ] || { comm -12 "$2/unknown" "$2/left" > "$2/next" && mv "$2/next" "$2/unknown"; }
}

# ----------[ Reporting ]----------

# Writes the touched files in the outbox, in reports that are not too large: write_reports <folder> <state>
write_reports() {
    local path had has files=0 reports=1
    [ -s "$2/touched" ] || return 0
    [ -f "$2/unknown" ] || : > "$2/unknown"
    : > "$2/files"
    head -n "$CHANGES_MOST" "$2/touched" | join -t "$TAB" -a 1 -e - -1 1 -2 3 -o 0,2.1 - "$2/had" |
        join -t "$TAB" -a 1 -e - -1 1 -2 3 -o 0,1.2,2.1 - "$2/has" > "$2/reporting"
    while IFS=$TAB read -r path had has; do
        describe_change "$1" "$2" "$path" "$had" "$has" > "$2/file"
        [ "$(wc -c < "$2/file")" -le "$BATCH_BYTES_MOST" ] || describe_by_name "$path" update > "$2/file"
        if [ "$files" -ge "$BATCH_FILES_MOST" ] ||
            [ $(($(wc -c < "$2/files") + $(wc -c < "$2/file"))) -gt "$BATCH_BYTES_MOST" ]; then
            write_report "$1" "$2" "$reports"
            reports=$((reports + 1))
            files=0
        fi
        cat "$2/file" >> "$2/files"
        files=$((files + 1))
    done < "$2/reporting"
    write_report "$1" "$2" "$reports"
}

# One changed file as a line of JSON, with its text before and after; without them when one of the two is not known, as
# of a file that is no text or too large. Nothing for a file whose text is the same:
# describe_change <folder> <state> <path> <its size before, or -> <its size now, or ->
describe_change() {
    local before="$2/text/$3" after="$2/new/$3" type=update
    [ "$4" != - ] || type=create
    [ "$5" != - ] || type=delete
    if [ ! -f "$2/seen" ] || grep -Fxq -e "$3" "$2/unknown"; then
        describe_by_name "$3" update
        return 0
    fi
    if grep -Fxq -e "$3" "$2/unsure"; then
        describe_by_name "$3" "$type"
        return 0
    fi
    case "$4" in - | 0) before=/dev/null ;; esac
    case "$5" in - | 0) after=/dev/null ;; *) is_own_file "$1" "$3" || rm -f "${2:?}/new/${3:?}" ;; esac
    if [ ! -e "$before" ] || [ ! -e "$after" ]; then
        describe_by_name "$3" "$type"
    elif [ "$type" != update ] || ! cmp -s "$before" "$after"; then
        jq -n -c --arg path "$3" --arg type "$type" --rawfile before "$before" --rawfile after "$after" \
            '{path: $path, type: $type, before: $before, after: $after}'
    fi
}

describe_by_name() {
    jq -n -c --arg path "$1" --arg type "$2" '{path: $path, type: $type, before: "", after: ""}'
}

# Whether the file stands in the folder itself, and is not reached through a link: is_own_file <folder> <path>
is_own_file() {
    local file="$1/$2"
    [ -f "$file" ] && [ ! -L "$file" ] && [ "$(real_folder "${file%/*}")" = "${file%/*}" ]
}

# The folder as it stands before the path of a file, from the top of the project on the user's machine.
print_shown_folder() {
    local top="$1"
    ! is_shared || top=$(real_folder "$JOURNAL_PROJECT_ROOT")
    [ "$1" = "$top" ] || printf '%s/\n' "${1#"$top"/}"
}

# Puts the described files in the outbox as one report, with an id by which the journal takes it only once:
# write_report <folder> <state> <its number in this look>
write_report() {
    [ -s "$2/files" ] || return 0
    jq -n -c --arg id "$(od -An -N 16 -t x1 /dev/urandom | tr -d ' \n')" --arg folder "$1" --arg call "$CALL" \
        --arg shown "$(print_shown_folder "$1")" --slurpfile files "$2/files" \
        '{id: $id, folder: $folder, files: [$files[] | .path = $shown + .path]}
            + if $call == "" then {} else {call: $call} end' > "$2/report"
    # The outbox of this run may have been removed while it was idle, so it is made again for each report.
    mkdir -p "$OUTBOX"
    mv "$2/report" "$OUTBOX/$(printf '%09d-%s-%03d' "$LOOK" "${2##*-}" "$3")"
    : > "$2/files"
}

# Sends the reports of this run, the oldest first, one at a time, with those that come in meanwhile. What is left when
# the journal stays away goes with the next look, as far as there is room for it.
send_reports() {
    local origin
    has_reports && origin=$(read_origin) || return 0
    in_turn "send-$SENDER" sending "$origin"
}

# Sends them to the address: send_waiting <origin>
send_waiting() {
    local report
    for report in "$OUTBOX"/held/*; do [ ! -f "$report" ] || mv "$report" "$OUTBOX/"; done
    while report=$(find_oldest_report) && settle_report "$1" "$report"; do :; done
    drop_oldest_reports
}

# Sends a report until the journal answers, and fails when it is away for two minutes, as for an update. A report the
# journal took or refuses is done; one it could not record now waits for the next look: settle_report <origin> <report>
settle_report() {
    local tries=0
    while [ "$tries" -lt 24 ]; do
        case "$(send_report "$1" "$2")" in
            000 | 1?? | 408 | 429 | 502 | 503 | 504) ;;
            2?? | 4??) rm -f "${2:?}" && return 0 ;;
            *) hold_report "$2" && return 0 ;;
        esac
        tries=$((tries + 1))
        sleep 5
    done
    return 1
}

# Lays a report aside, so those behind it go on.
hold_report() {
    mkdir -p "$OUTBOX/held" && mv "$1" "$OUTBOX/held/${1##*/}"
}

has_reports() {
    local report
    for report in "$OUTBOX"/* "$OUTBOX"/held/*; do
        [ ! -f "$report" ] || return 0
    done
    return 1
}

find_oldest_report() {
    local report
    for report in "$OUTBOX"/*; do
        [ -f "$report" ] || continue
        printf '%s\n' "$report"
        return 0
    done
    return 1
}

drop_oldest_reports() {
    local report
    for report in "$OUTBOX"/held/* "$OUTBOX"/*; do
        [ "$(du -sk "$OUTBOX" | cut -f 1)" -gt "$OUTBOX_KILOBYTES_MOST" ] || return 0
        [ ! -f "$report" ] || rm -f "${report:?}"
    done
}

# Prints the status the journal gives, or 000 when it cannot be reached.
send_report() {
    send_signed "${JOURNAL_TOKEN:-}" --max-time 60 --header 'Content-Type: application/json' --data-binary "@$2" \
        --output /dev/null --write-out '%{http_code}' "$1/file-edits" || :
}

main "$@"
