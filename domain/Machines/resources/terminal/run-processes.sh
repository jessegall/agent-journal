#!/bin/sh
set -eu

# Fetched over the pinned port and run from a pipe: it fetches the program of the journal, checks it and starts the
# first meeting, on the screens of the journal. Every question reads from the terminal, as the script is the pipe.

@LIBRARY@

# Writes the screens and the library that draws them into the folder.
write_screens() {
    mkdir -p "$1/lib" "$1/offline"
@SCREENS@
}

fail() {
    printf '%s\n' "$1" >&2
    exit 1
}

# Prints the system of this machine, the digest its program has to have and its length.
pick_system() {
    case "$(uname -s) $(uname -m)" in
        'Darwin arm64') printf 'mac-arm %s %s' @MAC_ARM@ @MAC_ARM_BYTES@ ;;
        'Darwin x86_64') printf 'mac-intel %s %s' @MAC_INTEL@ @MAC_INTEL_BYTES@ ;;
        'Linux aarch64' | 'Linux arm64') printf 'linux-arm %s %s' @LINUX_ARM@ @LINUX_ARM_BYTES@ ;;
        'Linux x86_64') printf 'linux-intel %s %s' @LINUX_INTEL@ @LINUX_INTEL_BYTES@ ;;
        *) return 1 ;;
    esac
}

# Fetches the address into the file in place of this shell, so the one who started it can end it.
fetch() {
    local url=$1 file=$2 pin=@PIN@
    set -- -o "$file" "$url"
    [ -z "$pin" ] || set -- --noproxy '*' --proto '=https' --insecure --pinnedpubkey "$pin" "$@"
    exec curl -q -fsS "$@"
}

has_digest() {
    [ "$(sha256_of "$2")" = "$1" ]
}

# Sets a value the screens read, as a text.
set_value() {
    HOME=/dev/null jq -c --arg name "$1" --arg value "$2" '.[$name] = $value' "$values" > "$values.next" && mv "$values.next" "$values"
}

# Sets a value the screens read, as a number.
set_number() {
    HOME=/dev/null jq -c --arg name "$1" --argjson value "$2" '.[$name] = $value' "$values" > "$values.next" && mv "$values.next" "$values"
}

# Ends the work beside the progress screen with how it went.
finish() {
    set_value outcome "$1"
    set_value finished yes
}

# Starts the values of the progress screen with the step that runs and its name.
start_progress() {
    HOME=/dev/null jq -nc --arg line @LINE@ --arg current "$1" --argjson started "$(date +%s)" \
        '{line: $line, current: $current, started: $started, done: "", total: "", words: "", note: "", finished: "",
          outcome: "", step_ready: "Done", step_program: "", step_check: "", step_connect: ""}' > "$values"
}

# Runs the work beside the progress screen until it says it ended; a quit of the screen ends the script.
show_beside() {
    "$@" < /dev/null > /dev/null 2>&1 &
    printf '%s' "$!" > "$TMPDIR/worker"
    run_screen "$screens/offline/machine-install.json" "$values" || exit 130
}

outcome_of_work() {
    HOME=/dev/null jq -r '.outcome // ""' "$values"
}

# Downloads the program from the first address that answers, with its length so far, and checks it.
get_program() {
    local address
    set_value step_program Running
    set_number total "$bytes"
    for address in @ADDRESSES@; do
        : > "$TMPDIR/program"
        fetch "$address/install/m/@NUMBER@/$system" "$TMPDIR/program" &
        printf '%s' "$!" > "$TMPDIR/fetching"
        while kill -0 "$(cat "$TMPDIR/fetching")" 2> /dev/null; do
            set_number done "$(($(wc -c < "$TMPDIR/program")))"
            sleep 0.2
        done
        wait "$(cat "$TMPDIR/fetching")" || continue
        rm -f "$TMPDIR/fetching"
        set_number done "$bytes"
        set_value step_program Done
        set_value step_check Running
        set_value current @STEP_CHECK@
        set_value total ''
        if ! has_digest "$digest" "$TMPDIR/program"; then
            set_value step_check Stopped
            finish changed
            return 0
        fi
        set_value step_check Done
        printf '%s' "$address" > "$TMPDIR/address"
        finish fetched
        return 0
    done
    rm -f "$TMPDIR/fetching"
    set_value step_program Stopped
    finish unreachable
}

# Shows what stopped and what to do, and gives 0 for Try again.
stop_screen() {
    HOME=/dev/null jq -nc --arg title "$1" --arg hint "$2" --arg retry "$3" '{title: $title, hint: $hint, retry: $retry}' \
        > "$TMPDIR/stop.json"
    run_screen_alone "$screens/offline/machine-stop.json" "$TMPDIR/stop.json" > /dev/null
}

# Ends the script with what stopped and what to do.
stop_here() {
    stop_screen "$1" "$2" '' || :
    release_menu
    printf '%s\n%s\n' "$1" "$2" > /dev/tty
    exit 1
}

cancel() {
    release_menu
    printf '%s\n' @CANCELLED@ > /dev/tty
    exit 0
}

# Ends the process whose number the file holds, when there is one.
end_process() {
    [ ! -f "$1" ] || kill "$(cat "$1")" 2> /dev/null || :
}

# Asks a yes or a no; Enter gives No, or Yes when the second word says so.
ask_choice() {
    local screen="$screens/offline/machine-choice.json"
    if [ "${2:-}" = yes ]; then
        HOME=/dev/null jq '.focus = "yes"' "$screen" > "$TMPDIR/machine-choice.json"
        screen="$TMPDIR/machine-choice.json"
    fi
    HOME=/dev/null jq -nc --arg question "$1" '{question: $question}' > "$TMPDIR/choice.json"
    run_screen_alone "$screen" "$TMPDIR/choice.json" > /dev/null || cancel
}

# Prints yes or no for the question asked last; the given letter counts when nothing was chosen.
chosen_answer() {
    case "$(HOME=/dev/null jq -r --arg otherwise "${1:-n}" '.answer // $otherwise' "$TMPDIR/choice.json")" in
        y) printf 'yes' ;;
        *) printf 'no' ;;
    esac
}

is_name() {
    case "$1" in *[[:cntrl:]]*) return 1 ;; esac
    [ -n "$1" ] && [ "${#1}" -le 60 ]
}

is_count() {
    case "$1" in '' | *[!0-9]*) return 1 ;; esac
    [ "$1" -gt 0 ] && [ "$1" -le 65535 ]
}

# Whether the text is an amount such as 4 GB or 512 MB; a number alone counts as gigabytes.
is_amount() {
    local amount
    amount=$(printf '%s' "$1" | tr -d ' ' | tr '[:lower:]' '[:upper:]')
    case "$amount" in *[MGT]B) amount=${amount%??} ;; esac
    case "$amount" in '' | *[!0-9]*) return 1 ;; esac
    [ "$amount" -gt 0 ]
}

# An amount as the program shows it, in the largest unit that leaves no rest.
shown_amount() {
    HOME=/dev/null jq -nr --argjson bytes "$1" '
        if $bytes % 1099511627776 == 0 then "\($bytes / 1099511627776) TB"
        elif $bytes % 1073741824 == 0 then "\($bytes / 1073741824) GB"
        else "\($bytes / 1048576 | floor) MB" end'
}

# Asks for the name of the machine and what it allows on one screen, proposing the four given, until all can be taken.
ask_setup() {
    local name=$1 places=$2 memory=$3 disk=$4 name_error='' places_error='' memory_error='' disk_error=''
    while :; do
        HOME=/dev/null jq -nc --arg name "$name" --arg places "$places" --arg memory "$memory" --arg disk "$disk" \
            --arg name_error "$name_error" --arg places_error "$places_error" --arg memory_error "$memory_error" \
            --arg disk_error "$disk_error" --arg line @LINE@ '$ARGS.named' > "$TMPDIR/setup.json"
        run_screen_alone "$screens/offline/machine-setup.json" "$TMPDIR/setup.json" > /dev/null || cancel
        name=$(HOME=/dev/null jq -r '.name // ""' "$TMPDIR/setup.json.typed")
        places=$(HOME=/dev/null jq -r '.places // ""' "$TMPDIR/setup.json.typed")
        memory=$(HOME=/dev/null jq -r '.memory // ""' "$TMPDIR/setup.json.typed")
        disk=$(HOME=/dev/null jq -r '.disk // ""' "$TMPDIR/setup.json.typed")
        name_error='' places_error='' memory_error='' disk_error=''
        is_name "$name" || name_error=@INVALID@
        is_count "$places" || places_error=@INVALID@
        is_amount "$memory" || memory_error=@INVALID@
        is_amount "$disk" || disk_error=@INVALID@
        [ -n "$name_error$places_error$memory_error$disk_error" ] || return 0
    done
}

# Asks what the program would ask, proposing what this machine allowed before.
ask_meeting() {
    local served="$machine_root/journal" host question places=3 memory='4 GB' disk='20 GB'
    if [ -f "$served/journal.json" ] && [ "$(HOME=/dev/null jq -r '.journal_key' "$served/journal.json")" != @JOURNAL_KEY@ ]; then
        host=$(HOME=/dev/null jq -r '.address | sub("^[^:]*://"; "") | split("/")[0]' "$served/journal.json")
        question=$(HOME=/dev/null jq -nr --arg text @OTHER_JOURNAL@ --arg host "$host" '$text | sub(":host"; $host)')
        ask_choice "$question"
        [ "$(chosen_answer)" = yes ] || cancel
        : > "$TMPDIR/other"
    fi
    if [ -f "$served/allowed.json" ]; then
        places=$(HOME=/dev/null jq -r '.places' "$served/allowed.json")
        memory=$(shown_amount "$(HOME=/dev/null jq -r '.memory_bytes' "$served/allowed.json")")
        disk=$(shown_amount "$(HOME=/dev/null jq -r '.disk_bytes' "$served/allowed.json")")
    fi
    ask_setup "${machine_name%%.*}" "$places" "$memory" "$disk"
    ask_choice @ASK_ATTENDED@ yes
    chosen_answer y > "$TMPDIR/attended"
    ask_choice @ASK_BY_ITSELF@
    chosen_answer > "$TMPDIR/by_itself"
    ask_choice @ASK_LOGIN@
    chosen_answer > "$TMPDIR/login"
}

# Follows what the program says, and shows it on the progress screen; once that is gone, in the terminal.
read_program() {
    local line words
    set_value step_connect Running
    while IFS= read -r line; do
        if [ -e "$TMPDIR/after" ]; then
            printf '%s\n' "$line" > /dev/tty
            continue
        fi
        case "$line" in
            *@COMPARE@*)
                IFS= read -r words
                set_value words "$words"
                set_value line @COMPARE@
                set_value note @PRESS@
                ;;
            *@STARTED@*) finish started ;;
            *@CONNECTED@*) finish connected ;;
            *@LINE_EXPIRED@*) finish expired ;;
            *@UNREACHABLE_AGAIN@*) set_value note @UNREACHABLE_AGAIN@ ;;
            *@CLOCK_WRONG@*) set_value note @CLOCK_WRONG@ ;;
            *@DOCKER_MISSING@*) set_value note @DOCKER_MISSING@ ;;
            *@DOCKER_OFF@*) set_value note @DOCKER_OFF@ ;;
        esac
    done < "$TMPDIR/said"
    [ "$(HOME=/dev/null jq -r '.finished' "$values")" = yes ] || finish failed
}

# Puts the program in its place and starts the first meeting with the answers, then follows it.
meet_journal() {
    local address folder="$machine_root/program/@VERSION@" pin=@PIN@ typed="$TMPDIR/setup.json.typed"
    address=$(cat "$TMPDIR/address")
    mkdir -p "$folder" "$HOME/.local/bin"
    chmod 700 "$TMPDIR/program"
    mv -f "$TMPDIR/program" "$folder/journal-machine"
    readlink "$HOME/.local/bin/journal-machine" > "$TMPDIR/linked" 2> /dev/null || :
    ln -sfn "$folder/journal-machine" "$HOME/.local/bin/journal-machine"
    mkfifo "$TMPDIR/said"
    set -- meet --address "wss://${address#https://}/connect" --journal-key @JOURNAL_KEY@ --order-key @ORDER_KEY@ \
        --meeting @NUMBER@
    [ -z "$pin" ] || set -- "$@" --pin "$pin"
    set -- "$@" --answer "name=$(HOME=/dev/null jq -r '.name' "$typed")" --answer "places=$(HOME=/dev/null jq -r '.places' "$typed")" \
        --answer "memory=$(HOME=/dev/null jq -r '.memory' "$typed")" --answer "disk=$(HOME=/dev/null jq -r '.disk' "$typed")" \
        --answer "attended=$(cat "$TMPDIR/attended")" --answer "by_itself=$(cat "$TMPDIR/by_itself")" \
        --answer "login=$(cat "$TMPDIR/login")"
    [ ! -f "$TMPDIR/other" ] || set -- "$@" --answer other_journal=yes
    JOURNAL_MACHINE_CODE=@CODE@ "$folder/journal-machine" "$@" < /dev/null > "$TMPDIR/said" 2>&1 &
    printf '%s' "$!" > "$TMPDIR/meeting"
    start_progress @STEP_CONNECT@
    set_value step_program Done
    set_value step_check Done
    show_beside read_program
}

# Leads the link of the program back to where it led before, or removes it when there was none.
restore_link() {
    local link="$HOME/.local/bin/journal-machine" linked
    linked=$(cat "$TMPDIR/linked")
    if [ -n "$linked" ]; then
        ln -sfn "$linked" "$link"
    else
        rm -f "$link"
    fi
}

# Prints the command that starts the program again: its name alone only when this shell finds it.
start_command() {
    if command -v journal-machine > /dev/null 2>&1; then
        printf 'journal-machine run'
    else
        printf '%s run' "$HOME/.local/bin/journal-machine"
    fi
}

# Shows that the machine is connected; a program that did not start at login goes on in this window.
show_connected() {
    rm -f "$TMPDIR/linked"
    if [ "$1" = started ]; then
        rm -f "$TMPDIR/meeting"
        HOME=/dev/null jq -nc --arg line @STARTED_LINE@ '{line: $line}' > "$TMPDIR/connected.json"
        run_screen_alone "$screens/offline/machine-connected.json" "$TMPDIR/connected.json" > /dev/null || :
        release_menu
        printf '✓ %s · %s\n' @CONNECTED@ @STARTED_LINE@ > /dev/tty
        return 0
    fi
    release_menu
    printf '✓ %s\n%s\n%s: %s\n' @CONNECTED@ @KEEP_OPEN@ @START_AGAIN@ "$(start_command)" > /dev/tty
    : > "$TMPDIR/after"
    wait "$(cat "$TMPDIR/meeting")"
}

# Ends what still runs beside the script and removes its folders, however the script ends.
clean_up() {
    end_process "$TMPDIR/worker"
    end_process "$TMPDIR/fetching"
    end_process "$TMPDIR/meeting"
    [ ! -f "$TMPDIR/linked" ] || restore_link
    [ -z "${screens:-}" ] || release_menu 2> /dev/null || :
    remove_work_folder
    rm -rf -- "${bundle:-}"
}

main() {
    local picked system digest bytes outcome machine_name machine_root values

    # The user of the line, whom the program holds the journal's yes to.
    export JOURNAL_MACHINE_OWNER=@OWNER@ JOURNAL_MACHINE_OWNER_NAME=@OWNER_NAME@

    picked=$(pick_system) || fail @UNSUPPORTED@
    system=${picked%% *}
    digest=${picked#* }
    bytes=${digest#* }
    digest=${digest% *}
    (: < /dev/tty) 2> /dev/null || fail @TERMINAL@

    umask 077
    bundle=$(mktemp -d "${TMPDIR:-/tmp}/journal-machine.XXXXXXXX")
    trap 'rm -rf -- "$bundle"' 0
    if ! command -v jq > /dev/null 2>&1; then
        printf '%s\n' @GETS_JQ@ > /dev/tty
        provide_jq "$bundle" > /dev/null
        PATH="$bundle/bin:$PATH"
        export PATH
        command -v jq > /dev/null 2>&1 || fail @JQ_MISSING@
    fi
    write_screens "$bundle"
    JOURNAL_BUNDLE=$bundle
    screens=$bundle
    . "$bundle/lib/menu.sh"
    has_menu_terminal < /dev/tty 2> /dev/tty || fail @TERMINAL@
    keep_work_folder
    trap clean_up 0
    hold_menu

    machine_root="${XDG_CONFIG_HOME:-$HOME/.config}/journal/machine"
    machine_name=$(uname -n)
    values="$TMPDIR/progress.json"
    while :; do
        start_progress @STEP_PROGRAM@
        show_beside get_program
        wait "$(cat "$TMPDIR/worker")" || :
        rm -f "$TMPDIR/worker"
        outcome=$(outcome_of_work)
        case "$outcome" in
            fetched) break ;;
            changed) stop_here @CHANGED@ @HINT_NEW@ ;;
            *) stop_screen @UNREACHABLE@ @HINT_RETRY@ yes || cancel ;;
        esac
    done

    ask_meeting
    meet_journal
    outcome=$(outcome_of_work)
    case "$outcome" in
        started | connected) show_connected "$outcome" ;;
        expired) stop_here @EXPIRED@ @HINT_NEW@ ;;
        *) stop_here @FAILED@ @HINT_NEW@ ;;
    esac
}

main "$@"
