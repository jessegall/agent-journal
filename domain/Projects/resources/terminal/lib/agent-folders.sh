# The folders of this machine the user lets agents work in, noted outside every project in a file only the user reads: one
# line each with the folder, the journal's address, the image and the key of the agents, apart by tabs.
#   . lib/agent-folders.sh

print_agents_home() {
    printf '%s/journal/agents\n' "${XDG_DATA_HOME:-$HOME/.local/share}"
}

list_agent_folders() {
    cat "$(print_agents_home)/folders" 2> /dev/null || :
}

# Notes the folder in place of what was noted for it at that address before.
note_agent_folder() {
    [ "$(printf '%s' "$1$2$3$4" | LC_ALL=C tr -d '[:cntrl:]')" = "$1$2$3$4" ] || return 1
    write_agent_folders "$1" "$2" "$(printf '%s\t%s\t%s\t%s' "$1" "$2" "$3" "$4")"
}

forget_agent_folder() {
    write_agent_folders "$1" "$2" ''
}

# Writes the noted folders without the one at the address, and with the added line when there is one.
write_agent_folders() (
    umask 077
    file=$(print_agents_home)/folders
    tab=$(printf '\t')
    mkdir -p "${file%/*}" || exit 1
    list_agent_folders | while IFS= read -r line; do
        case "$line" in "$1$tab$2$tab"*) ;; *) printf '%s\n' "$line" ;; esac
    done > "$file.new"
    [ -z "$3" ] || printf '%s\n' "$3" >> "$file.new"
    mv -f "$file.new" "$file"
)

# The key the work of agents in the folder is asked for with; nothing when no agent may work there.
read_agents_key() {
    local folder origin image key tab
    tab=$(printf '\t')
    list_agent_folders | while IFS=$tab read -r folder origin image key; do
        [ "$folder" != "$1" ] || [ "$origin" != "$2" ] || printf '%s\n' "$key"
    done
}
