# Starts the program that reads the files of FOLDER for the journal, and nothing else, and stays until it ends. The lines
# before it set READS_COPY, FOLDER, FOLDER_KEY, PRIVATE_NAMES and, for each system, the path it is fetched from and its SHA-256, and bring
# send_signed. With READS_COPY it reads the copy the terminal works in, and gets no FOLDER. The key of the program comes from the journal, asked with the key of the linked folder.
set -eu
umask 077

main() {
    local origin system path digest program name key
    [ "$READS_COPY" = no ] || FOLDER=$(print_own_copy) || { printf 'this terminal is in no copy\n' >&2; return 1; }
    is_project_folder || { printf 'the linked folder is not the one of this terminal\n' >&2; return 1; }
    ! holds_home || { printf 'a home folder is not opened\n' >&2; return 1; }
    origin=$(head -n 1 "$JOURNAL_ORIGIN_FILE")
    system=$(print_system)
    path=$(print_value "PATH_$system")
    digest=$(print_value "DIGEST_$system")
    program="${XDG_CACHE_HOME:-$HOME/.cache}/journal/files-program/$digest"
    has_digest "$digest" "$program" || fetch_program "$origin$path" "$digest" "$program"
    set --
    while IFS= read -r name; do
        [ -z "$name" ] || set -- "$@" "$name"
    done << NAMES
$PRIVATE_NAMES
NAMES
    key=$(send_signed "$(cat "${JOURNAL_ORIGIN_FILE%/*}/key")" --fail --max-time 20 --data-urlencode "folder=$FOLDER_KEY" \
        "$origin/projects/link/files") || { printf 'the journal gave no key\n' >&2; return 1; }
    printf '%s\n' "$key" | "$program" files "$origin" "$FOLDER" "$@"
}

# Whether the terminal, which starts everything in the folder it was opened in, is in the linked folder.
is_project_folder() {
    [ "$(pwd -P)" = "$FOLDER" ]
}

# The folder of the terminal, when that is a Git worktree of the folder this machine linked, by the worktree's own word.
print_own_copy() {
    local linked shared
    linked=${JOURNAL_ORIGIN_FILE%/.journal/*}
    [ "$linked" != "$JOURNAL_ORIGIN_FILE" ] || return 1
    shared=$(print_git_folder "$linked" --git-common-dir) || return 1
    [ "$(print_git_folder . --git-common-dir)" = "$shared" ] || return 1
    [ "$(print_git_folder . --git-dir)" != "$shared" ] || return 1
    [ "$(print_git_folder . --show-toplevel)" = "$(pwd -P)" ] || return 1
    pwd -P
}

# A folder Git names for this one, as a full path: print_git_folder <folder> <option of git rev-parse>
print_git_folder() (
    cd -P -- "$1" && cd -P -- "$(git rev-parse "$2" 2> /dev/null || printf /dev/null)" 2> /dev/null && pwd -P
)

# Whether the folder is the home folder of the user, or one around it.
holds_home() {
    local home
    home=$(cd "$HOME" && pwd -P)
    case "$home/" in
        "${FOLDER%/}/"*) return 0 ;;
    esac
    return 1
}

print_system() {
    case "$(uname -s) $(uname -m)" in
        'Darwin arm64') printf 'mac_arm' ;;
        'Darwin x86_64') printf 'mac_intel' ;;
        'Linux aarch64' | 'Linux arm64') printf 'linux_arm' ;;
        'Linux x86_64') printf 'linux_intel' ;;
        *) printf 'unsupported system\n' >&2; return 1 ;;
    esac
}

print_value() {
    eval "printf '%s' \"\$$1\""
}

has_digest() {
    [ -f "$2" ] || return 1
    printf '%s  %s\n' "$1" "$2" | { shasum -a 256 -c - > /dev/null 2>&1 || sha256sum -c - > /dev/null 2>&1; }
}

# Puts the program in its place once it has the digest the journal gave, so nothing else is ever started.
fetch_program() {
    local work="$3.$$"
    mkdir -p "${3%/*}"
    # shellcheck disable=SC2064
    trap "rm -f -- '$work'" EXIT
    if [ -n "${JOURNAL_TLS_PIN:-}" ]; then
        curl -q --silent --fail --max-time 240 --max-redirs 0 --noproxy '*' --proto '=https' --insecure \
            --pinnedpubkey "$JOURNAL_TLS_PIN" --output "$work" "$1"
    else
        curl -q --silent --fail --max-time 240 --max-redirs 0 --connect-to localhost::127.0.0.1: --output "$work" "$1"
    fi
    has_digest "$2" "$work" || { printf 'the program is not the one of the journal\n' >&2; return 1; }
    chmod 700 "$work"
    mv -f "$work" "$3"
}

main "$@"
