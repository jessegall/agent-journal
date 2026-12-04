#!/bin/sh
# Registers a terminal chat with the chosen server and starts it from its private home in .journal/<server>/<chat>.
set +x
set -u

. "$JOURNAL_BUNDLE/lib/menu.sh"
. "$JOURNAL_BUNDLE/lib/skills.sh"
. "$JOURNAL_BUNDLE/lib/project-tools-menu.sh"

main() {
    local origin key program token reply session config name model effort fixed_model fixed_effort values
    origin=$(cat "$JOURNAL_SERVER_FOLDER/origin")
    if [ "${1:-}" = tools ]; then
        shift
        project_tools_menu "$origin" "$@"
        exit $?
    fi

    key=$(cat "$JOURNAL_SERVER_FOLDER/key")
    program=$(choose_program "$origin" "${1:-}") || exit $?
    [ "$#" -eq 0 ] || shift
    if [ "$program" = tools ]; then
        project_tools_menu "$origin"
        exit $?
    fi

    . "$JOURNAL_BUNDLE/lib/programs/$program.sh"

    name="$(basename "$PWD") $(date '+%d %b %H:%M')"
    fixed_model=$(option_value --model "$@")
    fixed_effort=$(option_value --effort "$@")
    values=$(choose_chat "$origin" "$program" "$name" "$fixed_model" "$fixed_effort" "$@") || exit $?
    name=$(menu_value "$values" name) || exit 1
    model=$(menu_value "$values" model) || exit 1
    effort=$(menu_value "$values" effort) || exit 1

    token=$(make_secret)
    reply=$(register_chat "$origin" "$key" "$program" "$token" "$name" "$model" "$effort") || stop_unregistered
    session=$(printf '%s' "$reply" | jq -er '.session | select(type == "string" and test("^[0-9a-z]+$"))') ||
        stop_unregistered
    config=$(write_chat_config "$origin" "$session" "$reply") || stop_unconfigured
    run_program "$program" "$config" "$token" "$model" "$effort" "$@"
}

choose_program() {
    local origin=$1 requested=$2 values name first
    if [ -n "$requested" ]; then
        case "$requested" in
            *[!a-z0-9-]*) ;;
            *)
                if jq -e --arg command "$requested" 'any(.[]; .command == $command)' "$JOURNAL_BUNDLE/drivers.json" >/dev/null
                then
                    printf '%s\n' "$requested"
                    return
                fi
                ;;
        esac
        printf '%s\n' 'journal: choose a program from the journal menu.' >&2
        return 2
    fi

    first=$(jq -er '.[0].command' "$JOURNAL_BUNDLE/drivers.json") || return 1
    if ! menu_has_terminal; then
        printf '%s\n' "$first"
        return
    fi

    name=$(basename "$JOURNAL_PROJECT_ROOT")
    values=$(show_menu program chat_state "$origin" "$first" "$name" '' '') || return $?
    menu_value "$values" program
}

choose_chat() {
    local origin=$1 program=$2 name=$3 model=$4 effort=$5
    shift 5
    if menu_has_terminal && ! has_continue "$@"; then
        show_menu new-chat chat_state "$origin" "$program" "$name" "$model" "$effort"
        return $?
    fi

    chat_state "$origin" "$program" "$name" "$model" "$effort" |
        jq -er 'to_entries[] | select(.key == "defaultName" or .key == "model" or .key == "effort")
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
            --) return ;;
            -m) if [ "$option" = --model ]; then printf '%s' "${1:-}"; return; fi ;;
            "$option") printf '%s' "${1:-}"; return ;;
            "$option"=*) printf '%s' "${argument#*=}"; return ;;
        esac
    done
}

show_menu() (
    local menu=$1 state
    shift
    state=$(mktemp "${TMPDIR:-/tmp}/journal-menu-state.XXXXXXXX") || return 1
    trap 'rm -f -- "$state"' 0
    "$@" > "$state" || return 1
    menu_run "$JOURNAL_BUNDLE/menus/$menu.json" "$state"
)

chat_state() {
    local project folder
    project=$(basename "$JOURNAL_PROJECT_ROOT")
    folder="$JOURNAL_SERVER_FOLDER/folder.json"
    if [ ! -r "$folder" ]; then folder=/dev/null; fi
    jq -n --arg journal "$1" --arg program "$2" --arg name "$3" --arg model "$4" --arg effort "$5" \
        --arg path "$JOURNAL_PROJECT_ROOT" --arg project "$project" --slurpfile folders "$folder" \
        --slurpfile programs "$JOURNAL_BUNDLE/drivers.json" -f "$JOURNAL_BUNDLE/launcher-state.jq"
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
    printf '%s' "$reply"
}

stop_unregistered() {
    if menu_has_terminal; then
        menu_run "$JOURNAL_BUNDLE/menus/error.json" "$JOURNAL_BUNDLE/menus/registration-error.json" || :
    fi

    printf 'journal: the journal did not register this chat; nothing was started.\n' >&2
    exit 1
}

write_chat_config() (
    local origin=$1 session=$2 reply=$3 config
    config="$JOURNAL_SERVER_FOLDER/$session"
    umask 077
    mkdir "$config" || return 1
    prepare_program "$config" "$origin" "$reply" || return 1
    printf '%s\n' "$config"
)

stop_unconfigured() {
    printf 'journal: the chat configuration could not be written. No program was started.\n' >&2
    exit 1
}

run_program() {
    local program=$1 config=$2 model=$4 effort=$5 remaining argument
    local JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_CONTEXT_USAGE_READER
    JOURNAL_TOKEN=$3
    JOURNAL_ORIGIN_FILE="$JOURNAL_SERVER_FOLDER/origin"
    JOURNAL_CONTEXT_USAGE_READER="$JOURNAL_BUNDLE/$program-context-usage.jq"
    shift 5
    export JOURNAL_TOKEN JOURNAL_ORIGIN_FILE JOURNAL_CONTEXT_USAGE_READER

    remaining=$#
    while [ "$remaining" -gt 0 ]; do
        argument=$1
        shift
        remaining=$((remaining - 1))
        case "$argument" in
            --model|-m|--effort)
                [ "$remaining" -gt 0 ] || stop_unconfigured
                shift
                remaining=$((remaining - 1))
                ;;
            --model=*|--effort=*) ;;
            --)
                set -- "$@" "$argument"
                while [ "$remaining" -gt 0 ]; do
                    argument=$1
                    shift
                    set -- "$@" "$argument"
                    remaining=$((remaining - 1))
                done
                ;;
            *) set -- "$@" "$argument" ;;
        esac
    done

    cd "$config" || stop_unconfigured
    sh "$JOURNAL_BUNDLE/watch-transcript.sh" "$config" "$$" "$program" >/dev/null 2>&1 &
    launch_program "$config" "$model" "$effort" "$@"
}

main "$@"
