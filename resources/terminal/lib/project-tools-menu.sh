# Collects the selected command's inputs from its JSON form and runs it with separate arguments.
project_tools_state() {
    jq -n --arg origin "$1" '{journal: ($origin | sub("^https?://"; ""))}'
}

project_tools_menu() {
    local origin=$1 selected action values field value
    shift
    if [ "$#" -gt 0 ]; then
        exec sh "$JOURNAL_BUNDLE/project-tools.sh" "$@"
    fi

    selected=$(show_menu tools project_tools_state "$origin") || return $?
    action=$(menu_value "$selected" tool) || return 1
    case "$action" in
        push) set -- repository volume host ;;
        clone) set -- repository revision branch folder ;;
        worktree) set -- environment agent ;;
        *) return 1 ;;
    esac

    values=$(show_menu "$action" project_tools_state "$origin") || return $?
    for field do
        value=$(menu_value "$values" "$field") || return 1
        shift
        set -- "$@" "$value"
    done
    exec sh "$JOURNAL_BUNDLE/project-tools.sh" "$action" "$@"
}
