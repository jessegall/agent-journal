# Shows the project tools and runs the chosen one: a look at what differs before files are sent or got.
project_tools_state() {
    jq -n --arg origin "$1" '{journal: ($origin | sub("^https?://"; ""))}'
}

project_tools_menu() {
    local origin=$1 selected action
    shift
    if [ "$#" -gt 0 ]; then
        exec sh "$JOURNAL_BUNDLE/project-tools.sh" "$@"
    fi

    selected=$(show_menu tools project_tools_state "$origin") || return $?
    action=$(menu_value "$selected" tool) || return 1
    case "$action" in
        send | get) exec sh "$JOURNAL_BUNDLE/project-tools.sh" preview "$action" ;;
        *) return 1 ;;
    esac
}
