#!/bin/sh
# Runs journal claude in a folder linked to a journal: it registers a new chat, writes its settings and runs the
# program with the journal's hooks and tools. The stub passes JOURNAL_ORIGIN_FOLDER, JOURNAL_LINK_FOLDER, JOURNAL_BUNDLE.
set -u

. "$JOURNAL_BUNDLE/lib/menu.sh"
. "$JOURNAL_BUNDLE/lib/claude-login.sh"

main() {
    local origin key program token session config name model effort fixed_model fixed_effort values
    origin=$(cat "$JOURNAL_ORIGIN_FOLDER/origin")
    key=$(cat "$JOURNAL_LINK_FOLDER/key")
    program=$(choose_program "$origin" "${1:-}") || exit $?
    [ "$#" -eq 0 ] || shift

    name="$(basename "$PWD") $(date '+%d %b %H:%M')"
    fixed_model=$(option_value --model "$@")
    fixed_effort=$(option_value --effort "$@")
    values=$(choose_chat "$origin" "$program" "$name" "$fixed_model" "$fixed_effort" "$@") || exit $?
    name=$(menu_value "$values" name)
    model=$(menu_value "$values" model)
    effort=$(menu_value "$values" effort)

    token=$(make_secret)
    session=$(register_chat "$origin" "$key" "$program" "$token" "$name" "$model" "$effort") || stop_unregistered
    [ -n "$session" ] || stop_unregistered
    if menu_has_terminal && ! has_continue "$@"; then
        if [ -z "$fixed_model" ]; then set -- --model "$model" "$@"; fi
        if [ -z "$fixed_effort" ]; then set -- --effort "$effort" "$@"; fi
    fi

    config=$(write_chat_config "$origin" "$session" "$program") || stop_unconfigured
    run_program "$program" "$config" "$token" "$@"
}

choose_program() {
    local origin=$1 requested=$2 values name
    case "$requested" in
        claude) printf 'claude\n' ;;
        '')
            if ! menu_has_terminal; then
                printf 'claude\n'
                return
            fi
            name="$(basename "$PWD")"
            values=$(show_chat_menu program "$origin" claude "$name" '' '') || return $?
            menu_value "$values" program
            ;;
        *)
            printf 'journal: start a chat here with: journal claude\n' >&2
            return 2
            ;;
    esac
}

choose_chat() {
    local origin=$1 program=$2 name=$3 model=$4 effort=$5
    shift 5
    if menu_has_terminal && ! has_continue "$@"; then
        show_chat_menu new-chat "$origin" "$program" "$name" "$model" "$effort"
        return $?
    fi

    chat_state "$origin" "$program" "$name" "$model" "$effort" |
        jq -r 'to_entries[] | select(.key == "defaultName" or .key == "model" or .key == "effort")
               | (if .key == "defaultName" then "name" else .key end) + "=" + (.value | tojson)'
}

has_continue() {
    local argument
    for argument do
        [ "$argument" != --continue ] || return 0
    done
    return 1
}

option_value() {
    local option=$1 argument
    shift
    while [ "$#" -gt 0 ]; do
        argument=$1
        shift
        case "$argument" in
            "$option") printf '%s' "${1:-}"; return ;;
            "$option"=*) printf '%s' "${argument#*=}"; return ;;
        esac
    done
}

show_chat_menu() (
    local menu=$1 state
    shift
    state=$(mktemp "${TMPDIR:-/tmp}/journal-menu-state.XXXXXXXX") || return 1
    trap 'rm -f -- "$state"' 0
    chat_state "$@" > "$state" || return 1
    menu_run "$JOURNAL_BUNDLE/menus/$menu.json" "$state"
)

chat_state() {
    local project folder
    project=$(basename "$PWD")
    folder="$JOURNAL_LINK_FOLDER/folder.json"
    if [ ! -r "$folder" ]; then folder=/dev/null; fi
    jq -n --arg journal "$1" --arg program "$2" --arg name "$3" --arg model "$4" --arg effort "$5" \
        --arg path "$PWD" --arg project "$project" --slurpfile folders "$folder" -f "$JOURNAL_BUNDLE/launcher-state.jq"
}

make_secret() {
    od -An -N32 -tx1 /dev/urandom | tr -d ' \n'
}

sha256_of() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
}

# The folder key reaches curl on its standard input and the journal keeps only the token's digest.
register_chat() {
    local digest name=$5 model=$6 effort=$7 terminal reply
    digest=$(printf '%s' "$4" | sha256_of)
    terminal="tty-$(make_secret | cut -c1-8)"
    reply=$(printf 'header = "Authorization: Bearer %s"\n' "$2" | curl -q --config - --silent --fail --max-time 20 \
        --data-urlencode "command=$3" --data-urlencode "name=$name" --data-urlencode "terminal=$terminal" \
        --data-urlencode "token_digest=$digest" --data-urlencode "model=$model" --data-urlencode "effort=$effort" \
        --header 'Accept: application/json' "$1/terminal/sessions") || return 1
    printf '%s' "$reply" | sed -n 's/.*"session":"\([0-9a-z]*\)".*/\1/p'
}

stop_unregistered() {
    if menu_has_terminal; then
        menu_run "$JOURNAL_BUNDLE/menus/error.json" "$JOURNAL_BUNDLE/menus/registration-error.json" || :
    fi

    printf 'journal: the journal did not register this chat; nothing was started.\n' >&2
    exit 1
}

# Each chat keeps its own program folder, with the journal's hooks and tools written from the bundle's templates.
write_chat_config() (
    local origin=$1 session=$2 program=$3 config
    config="$JOURNAL_ORIGIN_FOLDER/agents/$session/$program"
    umask 077
    mkdir -p "$config" && chmod 700 "$config" || return 1
    sed "s#__BUNDLE__#$JOURNAL_BUNDLE#g" "$JOURNAL_BUNDLE/claude-settings.json" > "$config/settings.json" || return 1
    sed "s#__ORIGIN__#$origin#g" "$JOURNAL_BUNDLE/claude-mcp.json" > "$config/journal-mcp.json" || return 1
    write_claude_state "$config" || return 1
    copy_claude_login "$config" || return 1
    printf '%s\n' "$config"
)

stop_unconfigured() {
    printf 'journal: the chat configuration could not be written. Claude Code was not started.\n' >&2
    exit 1
}

# The token travels in the program's environment, never in an argument a process listing shows.
run_program() {
    local program CLAUDE_CONFIG_DIR JOURNAL_TOKEN JOURNAL_ORIGIN_FILE
    program=$1
    CLAUDE_CONFIG_DIR=$2
    JOURNAL_TOKEN=$3
    JOURNAL_ORIGIN_FILE="$JOURNAL_ORIGIN_FOLDER/origin"
    shift 3
    export CLAUDE_CONFIG_DIR JOURNAL_TOKEN JOURNAL_ORIGIN_FILE
    # The watcher follows the transcript for as long as this process, which becomes the program, lives.
    sh "$JOURNAL_BUNDLE/watch-transcript.sh" "$CLAUDE_CONFIG_DIR" "$$" > /dev/null 2>&1 &
    exec "$program" --setting-sources user --strict-mcp-config --mcp-config "$CLAUDE_CONFIG_DIR/journal-mcp.json" "$@"
}

main "$@"
