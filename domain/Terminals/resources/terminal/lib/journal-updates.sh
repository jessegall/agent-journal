# Keeps the client files of a journal up to date by themselves, once the user of this machine chose Always for its
# address. They lie apart for each address, so what one journal sends never runs in a terminal of another. The digest
# proves that they are whole, not that they are honest. Needs digest.sh and signed-request.sh.

# The most bytes the answer with the files may hold.
UPDATE_BYTES_LIMIT=8388608
# The most files it may hold.
UPDATE_FILES_LIMIT=1000
# The minutes before files that could not be fetched are asked for again, and those a fetch may take.
UPDATE_RETRY_MINUTES=5

# The folder of the files of one address, with a dash for each character that is no letter or number. The shell does it
# alone, as every sign of a terminal needs it: print_updates_folder <origin>
print_updates_folder() {
    local rest=$1 name=
    while [ -n "$rest" ]; do
        case "$rest" in
            [A-Za-z0-9]*) name=$name${rest%"${rest#?}"} ;;
            *) name=$name- ;;
        esac
        rest=${rest#?}
    done
    printf '%s/journal/journals/%s\n' "${XDG_DATA_HOME:-$HOME/.local/share}" "$name"
}

# Whether the user chose Always for this very address on this machine: updates_by_itself <origin>
updates_by_itself() {
    local always='' file
    [ -n "$1" ] || return 1
    file=$(print_updates_folder "$1")/always
    [ -f "$file" ] || return 1
    read -r always < "$file" || :
    [ "$always" = "$1" ]
}

# Keeps the yes of the user. Two addresses that give one folder name are not told apart by it, so the second is refused:
# keep_always <origin>
keep_always() (
    umask 077
    folder=$(print_updates_folder "$1")
    [ ! -f "$folder/always" ] || updates_by_itself "$1" || exit 1
    mkdir -p "$folder" && printf '%s\n' "$1" > "$folder/always.new" && mv -f "$folder/always.new" "$folder/always"
)

# Takes the yes back; its terminals keep the files they have: forget_always <origin>
forget_always() {
    ! updates_by_itself "$1" || rm -f -- "$(print_updates_folder "$1")/always"
}

# Keeps the answer chosen on a screen for the address in UPDATES_ORIGIN, which its script names.
action_keep_updates() {
    case "$(action_value "$1" answer)" in
        always) is_private_address "$UPDATES_ORIGIN/" && keep_always "$UPDATES_ORIGIN" ;;
        *) forget_always "$UPDATES_ORIGIN" ;;
    esac
}

# The client a terminal of the address goes on with: the newest its journal sent, or else the one installed on this
# machine beside the given one; nothing without either. Without the yes a client the journal sent stays the given one:
# print_newest_client <origin> <client>
print_newest_client() {
    local clients newest= sent
    clients=${2%/*}
    sent=$(print_updates_folder "$1")
    if updates_by_itself "$1"; then
        [ ! -f "$sent/current" ] || clients=$sent
    elif [ "$clients" = "$sent" ]; then
        printf '%s\n' "$2"
        return
    fi
    [ ! -f "$clients/current" ] || read -r newest < "$clients/current"
    case "$newest" in '' | *[!0-9a-f]*) return 1 ;; esac
    printf '%s\n' "$clients/$newest"
}

# Fetches the files of the digest for all terminals of the address, with Always or a yes for it in UPDATE_YES; fails,
# and keeps why, when they do not come:
#   fetch_client <origin> <key> <address of the files> <digest> <client that runs>
fetch_client() {
    local folder digest=$4 reason=
    folder=$(print_updates_folder "$1")
    is_client_digest "$digest" && { updates_by_itself "$1" || [ "$digest" = "${UPDATE_YES:-}" ]; } || return 1
    ! has_failed_lately "$folder" "$digest" || return 1
    (umask 077 && mkdir -p "$folder") || return 1
    take_update_lock "$folder" || return 1
    holds_client "$folder/$digest" "$digest" || reason=$(fetch_files "$2" "$3" "$folder" "$digest" "$5")
    [ -n "$reason" ] || use_client "$folder" "$digest" || reason=unwritten
    if [ -n "$reason" ]; then
        printf '%s %s\n' "$digest" "$reason" > "$folder/failed"
    else
        rm -f -- "$folder/failed"
        remove_old_clients "$folder"
    fi
    rm -rf -- "$folder/lock"
    [ -z "$reason" ]
}

# Whether the folder holds the very files of the digest, so one that was changed or lost there is fetched again:
# holds_client <folder> <digest>
holds_client() {
    [ -f "$1/launcher.sh" ] && [ "$(print_client_digest "$1")" = "$2" ]
}

# Why the files with the digest did not come, as one word; nothing when they came or were not tried:
# print_update_failure <origin>
print_update_failure() {
    local file reason=
    file=$(print_updates_folder "$1")/failed
    [ ! -f "$file" ] || read -r _ reason < "$file"
    case "$reason" in unreached | damaged | unwritten) printf '%s\n' "$reason" ;; esac
}

is_client_digest() {
    case "$1" in *[!0-9a-f]*) return 1 ;; esac
    [ "${#1}" -eq 64 ]
}

has_failed_lately() {
    local digest=
    [ -n "$(find "$1/failed" -mmin "-$UPDATE_RETRY_MINUTES" 2> /dev/null)" ] || return 1
    read -r digest _ < "$1/failed"
    [ "$digest" = "$2" ]
}

# Only one program at a time fetches; the lock of one that is gone, or that takes too long, is taken over.
take_update_lock() {
    if ! mkdir "$1/lock" 2> /dev/null; then
        is_lock_left "$1/lock" || return 1
        rm -rf -- "$1/lock"
        mkdir "$1/lock" 2> /dev/null || return 1
    fi
    printf '%s\n' "$$" > "$1/lock/pid"
}

is_lock_left() {
    local holder
    [ -z "$(find "$1" -prune -mmin "+$UPDATE_RETRY_MINUTES" 2> /dev/null)" ] || return 0
    holder=$(cat "$1/pid" 2> /dev/null)
    [ -n "$holder" ] && ! kill -0 "$holder" 2> /dev/null
}

# Puts the files in the folder of their digest once they are whole and checked, and prints why when they are not:
# fetch_files <key> <address of the files> <folder> <digest> <client that runs>
fetch_files() (
    umask 077
    work=$(mktemp -d "$3/.fetched.XXXXXXXX") || { printf 'unwritten\n'; exit; }
    trap 'rm -rf -- "$work"' EXIT
    if ! is_private_address "$2" || ! send_signed "$1" --fail --connect-timeout 10 --max-time 120 \
        --max-filesize "$UPDATE_BYTES_LIMIT" --header 'Accept: application/json' --output "$work/answer.json" "$2" ||
        [ "$(wc -c < "$work/answer.json")" -gt "$UPDATE_BYTES_LIMIT" ]; then
        printf 'unreached\n'
        exit
    fi
    if ! has_plain_files "$work/answer.json"; then
        printf 'damaged\n'
        exit
    fi
    if ! mkdir "$work/client" || ! write_files "$work/answer.json" "$work/client" || ! mark_source "$work/client" "$5"; then
        printf 'unwritten\n'
        exit
    fi
    if [ "$(print_client_digest "$work/client")" != "$4" ]; then
        printf 'damaged\n'
        exit
    fi
    place_client "$work/client" "${3:?}/$4" || printf 'unwritten\n'
)

# Puts the files in the folder. Terminals run from the files that stand there already, so each is replaced at once and
# none is missing meanwhile: place_client <new files> <folder>
place_client() {
    local name
    [ -d "$2" ] || { mv "$1" "$2"; return; }
    print_client_files "$2" | while IFS= read -r name; do
        [ -f "$1/$name" ] || rm -f -- "$2/$name"
    done
    print_client_files "$1" | while IFS= read -r name; do
        mkdir -p "$2/${name%/*}" && mv -f "$1/$name" "$2/$name" || exit 1
    done
}

print_client_files() (
    cd "$1" && find . -type f
)

# Files that run on this machine come over HTTPS, or from this machine itself.
is_private_address() {
    case "$1" in
        https://* | http://127.0.0.1[:/]* | http://localhost[:/]* | 'http://[::1]'[:/]*) return 0 ;;
    esac
    return 1
}

# Whether every file of the answer is a text under a plain name inside the client. The names the digest leaves out are
# written here and never come from the journal.
has_plain_files() {
    HOME=/dev/null jq -e --argjson most "$UPDATE_FILES_LIMIT" '
        .files | type == "object" and length > 0 and length <= $most and all(to_entries[];
            (.value | type == "string")
            and (.key | test("\\A[A-Za-z0-9_-][A-Za-z0-9._-]*(/[A-Za-z0-9_-][A-Za-z0-9._-]*)*\\z"))
            and (.key | IN("repository", "branch", "refused-commit") | not))
    ' "$1" > /dev/null 2>&1
}

write_files() {
    local name
    HOME=/dev/null jq -r '.files | keys[]' "$1" | {
        while IFS= read -r name; do
            mkdir -p "$2/$(dirname "$name")" && HOME=/dev/null jq -j --arg name "$name" '.files[$name]' "$1" > "$2/$name" || exit 1
            # The answer names no file modes; a script says itself that it is one.
            [ "$(head -c 2 "$2/$name" | tr -d '\000')" != '#!' ] || chmod 0700 "$2/$name" || exit 1
        done
    }
}

# A client names where it was installed from; these files keep what the client before them names.
mark_source() {
    cat "$2/repository" > "$1/repository" 2> /dev/null || : > "$1/repository" || return 1
    cat "$2/branch" > "$1/branch" 2> /dev/null || : > "$1/branch"
}

# The one that was in use until now stays too, as terminals still go over from it.
use_client() {
    local before=
    [ ! -f "$1/current" ] || read -r before < "$1/current"
    [ "$before" != "$2" ] || return 0
    cp "$1/$2/run-newest.sh" "$1/run-newest.sh.new" && mv -f "$1/run-newest.sh.new" "$1/run-newest.sh" || return 1
    [ -z "$before" ] || printf '%s\n' "$before" > "$1/before"
    printf '%s\n' "$2" > "$1/current.new" && mv -f "$1/current.new" "$1/current"
}

# Removes the files that are neither in use nor the ones before, unless a program that runs names them.
remove_old_clients() {
    local folder programs current before=
    read -r current < "$1/current" || return 0
    [ ! -f "$1/before" ] || read -r before < "$1/before"
    programs=$(ps -axww -o args= 2> /dev/null)
    # A list that does not hold this program itself is not whole, so it does not show what is unused.
    case "$programs" in *"${JOURNAL_BUNDLE:?}"*) ;; *) return 0 ;; esac
    for folder in "$1"/*; do
        is_client_digest "${folder##*/}" || continue
        case "${folder##*/}" in "$current" | "$before") continue ;; esac
        case "$programs" in *"$folder/"*) continue ;; esac
        rm -rf -- "$folder"
    done
}
