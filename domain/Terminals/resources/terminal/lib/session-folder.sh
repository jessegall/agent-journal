# The folder kept for the session of an agent. A driver takes a text at a new path for a new text and adds it to the
# session again, so what it reads by path cannot stand in the folder of a run, which is new at every start.

# Prints the folder of the session this chat folder carries, making both when it has none: print_session_folder <chat folder>
print_session_folder() {
    local place=''
    [ ! -s "$1/session-folder" ] || read -r place < "$1/session-folder"
    case "$place" in
        '' | *[!0-9A-Za-z]*)
            place=${1##*/}
            printf '%s\n' "$place" > "$1/session-folder" || return 1
            ;;
    esac
    mkdir -p "$JOURNAL_SERVER_FOLDER/session-folders/$place" || return 1
    printf '%s\n' "$JOURNAL_SERVER_FOLDER/session-folders/$place"
}

# A run that goes on in the session of an earlier one takes over the folder of that session, and has its driver point at
# it: carry_session_folder <chat folder> <earlier chat folder>
carry_session_folder() {
    local earlier='' own=''
    [ ! -s "$2/session-folder" ] || read -r earlier < "$2/session-folder"
    case "$earlier" in '' | *[!0-9A-Za-z]*) return 0 ;; esac
    [ ! -s "$1/session-folder" ] || read -r own < "$1/session-folder"
    [ "$own" != "$earlier" ] || return 0
    printf '%s\n' "$earlier" > "$1/session-folder" || return 1
    # The folder this run made before it knew the session is read by nothing.
    [ "$own" != "${1##*/}" ] || rm -rf -- "$JOURNAL_SERVER_FOLDER/session-folders/$own"
    ! command -v use_session_folder > /dev/null || use_session_folder "$1"
}
