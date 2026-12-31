#!/bin/sh
# Shared by the updaters: the journal asks in storage/installation/requests and reads storage/installation/reports. A
# request is moved to .update/requests, which no container mounts, before it is read, and the scripts read only there.
#   . scripts/lib/lock.sh; . scripts/lib/update-requests.sh

# The longest line a request may be.
MOST_REQUEST_CHARACTERS=100

# The switches an earlier release kept in storage/installation/updates.
EARLIER_SWITCHES="auto build-cache hot-reload machine-network agent-memory"

# The requests the journal's pages show until the updater is done with them.
SHOWN_REQUESTS="request uninstall docker-memory docker-restart extension-request"

# Prints the line of a request; fails unless it is a plain file of one short line in one of the forms. A form is a word
# the line has to be, or number for digits: read_request <file> <form>...
read_request() {
    local line form
    line=$(read_single_line "$1") || return 1
    shift
    for form in "$@"; do
        ! fits_form "$line" "$form" || {
            printf '%s\n' "$line"
            return 0
        }
    done
    return 1
}

fits_form() {
    case $2 in
        number) is_number "$1" ;;
        extension-change) is_extension_change "$1" ;;
        id) is_id "$1" ;;
        *) [ "$1" = "$2" ] ;;
    esac
}

# install, uninstall-keep or uninstall-delete, the id it is for and the id of the change.
is_extension_change() {
    local ids
    case $1 in 'install '* | 'uninstall-keep '* | 'uninstall-delete '*) ;; *) return 1 ;; esac
    ids=${1#* }
    case $ids in *' '*) ;; *) return 1 ;; esac
    is_id "${ids%% *}" && is_id "${ids#* }"
}

# An id of 26 small letters and digits.
is_id() {
    local LC_ALL=C
    case $1 in *[!0-9a-z]*) return 1 ;; esac
    [ "${#1}" -eq 26 ]
}

# Digits alone, without a leading zero, which arithmetic reads as another base.
is_number() {
    case $1 in '' | *[!0-9]* | 0?*) return 1 ;; esac
}

# The text when it is a number, else 0, for arithmetic.
print_number() {
    ! is_number "$1" || {
        printf '%s\n' "$1"
        return
    }
    printf '0\n'
}

# The one line of a plain file, never of a link; fails for more lines or a longer one.
read_single_line() {
    local text newline='
'
    [ -f "$1" ] && [ ! -L "$1" ] || return 1
    text=$(head -c 200 -- "$1" 2> /dev/null && printf x) || return 1
    text=${text%x}
    text=${text%"$newline"}
    case $text in *"$newline"*) return 1 ;; esac
    [ "${#text}" -le "$MOST_REQUEST_CHARACTERS" ] || return 1
    printf '%s\n' "$text"
}

# The forms the line of a request may have.
print_request_forms() {
    case $1 in
        request | factory-reset | docker-memory-cancel | docker-restart) printf 'yes\n' ;;
        extension-request) printf 'extension-change\n' ;;
        extension-stop) printf 'id\n' ;;
        uninstall) printf 'yes no\n' ;;
        auto | hot-reload | network-switch) printf 'on off\n' ;;
        build-cache) printf 'clear keep\n' ;;
        machine-network) printf 'network off\n' ;;
        docker-memory | agent-memory) printf 'number\n' ;;
    esac
}

# Reads a request the updater took, or a switch as it was last given: read_taken <folder of the journal> <name>
read_taken() {
    # The forms are words.
    # shellcheck disable=SC2046
    read_request "$1/.update/requests/$2" $(print_request_forms "$2")
}

# Takes each request of these names out of the folder the journal writes in:
#   take_requests <folder of the journal> <reports folder> <name>...
take_requests() {
    local folder=$1 reports=$2 name
    shift 2
    for name in "$@"; do
        take_request "$folder" "$reports" "$name"
    done
}

# Moves a request into a new folder of its own before anything looks at it. What was no file of a right form goes; a
# folder that holds something stays where it was moved to, and nothing walks through it.
take_request() {
    local given=$1/storage/installation/requests/$3 holder
    [ -e "$given" ] || [ -L "$given" ] || return 0
    mkdir -p "$1/.update/requests"
    holder=$(mktemp -d "$1/.update/requests/taken.XXXXXX") || return 0
    if mv -f -- "$given" "$holder/$3" 2> /dev/null; then
        keep_request "$1" "$2" "$3" "$holder/$3"
        rm -f -- "$holder/$3" "$holder/line" 2> /dev/null || rmdir "$holder/$3" 2> /dev/null || :
    fi
    rmdir "$holder" 2> /dev/null || :
}

# Keeps the line of a moved request under its name when it has a right form:
#   keep_request <folder of the journal> <reports folder> <name> <moved file>
keep_request() {
    local line holder
    # The forms are words.
    # shellcheck disable=SC2046
    line=$(read_request "$4" $(print_request_forms "$3")) || return 0
    holder=$(dirname "$4")
    printf '%s\n' "$line" > "$holder/line"
    mv -f "$holder/line" "$1/.update/requests/$3"
    [ "$3" != docker-memory-cancel ] || drop_taken "$1" "$2" docker-memory docker-restart
    report_taken "$2" "$3" "$line"
}

# Reports a request the journal's pages show, with the time it was taken: report_taken <reports folder> <name> <line>
report_taken() {
    case " $SHOWN_REQUESTS " in *" $2 "*) ;; *) return 0 ;; esac
    mkdir -p "$1"
    printf '%s %s\n' "$3" "$(date +%s)" > "$1/taken-$2.new"
    mv -f "$1/taken-$2.new" "$1/taken-$2"
}

# Forgets requests that are done: drop_taken <folder of the journal> <reports folder> <name>...
drop_taken() {
    local folder=$1 reports=$2 name
    shift 2
    for name in "$@"; do
        # Most rounds there is nothing to forget, and then no program starts.
        [ -e "$folder/.update/requests/$name" ] || [ -L "$folder/.update/requests/$name" ] ||
            [ -e "$reports/taken-$name" ] || continue
        rm -f -- "$folder/.update/requests/$name" "$reports/taken-$name"
    done
}

# Writes the line whole, and only when the file holds another: write_changed_line <file> <line>
write_changed_line() {
    [ "$(cat "$1" 2> /dev/null)" != "$2" ] || return 0
    printf '%s\n' "$2" > "$1.new"
    mv -f "$1.new" "$1"
}

# Readies the folders of a round. Fails while an update runs and the switches of an earlier release are not read yet, as
# the update can go back to that release: prepare_updater_folders <folder of the journal>
prepare_updater_folders() {
    [ -d "$1/.update/requests" ] && [ -d "$1/storage/installation/reports" ] ||
        mkdir -p "$1/.update/requests" "$1/storage/installation/reports"
    adopt_earlier_switches "$1"
}

# Reads once what an earlier release kept in storage/installation/updates, which nothing reads after that. The mark in
# .update says it was done.
adopt_earlier_switches() {
    local earlier=$1/storage/installation/updates mark=$1/.update/switches-adopted name
    [ ! -e "$mark" ] || return 0
    if [ -d "$earlier" ]; then
        ! lock_is_held "$1/.update/lock" || return 1
        for name in $EARLIER_SWITCHES; do
            adopt_switch "$1" "$earlier/$name" "$name"
        done
        adopt_switch "$1" "$earlier/network/switch" network-switch
        adopt_machine_port "$1"
    fi
    : > "$mark"
}

# A switch taken since stays as it is: adopt_switch <folder of the journal> <earlier file> <name>
adopt_switch() {
    local line
    [ ! -e "$1/.update/requests/$3" ] || return 0
    # The forms are words.
    # shellcheck disable=SC2046
    line=$(read_request "$2" $(print_request_forms "$3")) || return 0
    printf '%s\n' "$line" > "$1/.update/requests/$3"
}

# Connected machines keep the port they know, so it is asked of Docker while the door of the earlier release runs. The
# word earlier as what the door runs on has the next round make it anew, or close it.
adopt_machine_port() {
    local reports=$1/storage/installation/reports address port
    [ ! -e "$reports/machine-network-port" ] || return 0
    address=$(cd "$1" && docker compose --profile machine-connect port machine-connect 54719 2> /dev/null) || return 0
    port=${address##*:}
    is_number "$port" || return 0
    printf '%s\n' "$port" > "$reports/machine-network-port"
    printf 'earlier\n' > "$reports/machine-network-bound"
}
