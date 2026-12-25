# Removes the folders of chats the journal is done with, for the check of every minute in end-commands.sh: those of
# subagents that were cleaned up and of chats that were deleted. It uses print_copy_branches of sweep-copies.sh.

# Every ten minutes, as a project can have hundreds of them.
#   sweep_chats <folder of the chats> <origin>
sweep_chats() {
    local checked="$1/.chats-checked" names name
    [ -z "$(find "$checked" -prune -mmin -10 2> /dev/null)" ] || return 0
    : > "$checked"
    names=$(ls "$1" 2> /dev/null | LC_ALL=C grep -Ex '[0-9A-Za-z]{26}')
    [ -n "$names" ] || return 0
    names=$(printf '%s' "$names" | tr '\n' ',')
    for name in $(print_answer doneChats "$(request_journal "$2" "chats=$names&copies=$(print_copy_branches)")"); do
        case ",$names," in *",$name,"*) remove_chat "$1/$name" ;; esac
    done
}

# A folder something still runs in stays until a later look, as does a link.
remove_chat() {
    [ -d "$1" ] && [ ! -L "$1" ] || return 0
    ! is_chat_running "$PROCESSES" "$1" || return 0
    rm -rf -- "$1"
}
