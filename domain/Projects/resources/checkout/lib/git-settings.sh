# Gives each agent that works in a repository Git settings of its own, so Git starts no program another agent named. They
# stand in .git/journal/agents/<checkout>, which the container of the agent sees as .git/journal; .git/commondir leads Git
# there. Sourced by prepare.sh, with plain-settings.sh.

# What the folder of an agent leads back to the repository for. Its container sees the objects and the worktrees there as
# mounts: Git refuses to clone linked objects, and a worktree finds the settings of its agent two folders up.
LINKED_NAMES='HEAD refs packed-refs logs shallow'

# The days the settings of an agent that works here no longer stay.
SETTINGS_DAYS=1

# Prints "settings-ready" once CHECKOUT has its settings; nothing for a folder without a repository of its own.
lay_out_git_settings() {
    local repository settings folder
    repository=$(find_shared_repository) || return 0
    settings=$repository/journal
    [ ! -L "$settings" ] || rm "$settings"
    mkdir -p "$settings/agents" "$settings/shared/hooks" "$settings/shared/info" "$repository/hooks" "$repository/info" \
        "$repository/logs" "$repository/worktrees"
    write_shared_settings "$repository" "$settings/shared"
    write_agent_settings "$repository" "$settings/agents/$CHECKOUT"
    remove_old_agent_settings "$settings/agents"
    for folder in "$settings/agents"/*/; do link_shared_names "$repository" "${folder%/}"; done
    replace_link "$settings/worktrees" ../worktrees
    echo 'settings-ready'
}

# The repository of a plain folder, or the one a worktree shares; never one that stands elsewhere.
find_shared_repository() {
    local repository=$SOURCE/.git
    [ -d "$repository" ] || repository=$COMMON
    [ -d "$repository" ] && [ ! -L "$repository" ] && [ -f "$repository/HEAD" ] || return 1
    printf '%s\n' "$repository"
}

# What the containers see in place of the repository's own settings, hooks and attributes. Without a container, Git finds
# those where they always were.
write_shared_settings() {
    copy_plain_settings "$1/config" "$2/config.new"
    overwrite_file "$2/config.new" "$2/config"
    copy_exclude "$1" "$2"
    printf 'journal\n' > "$2/commondir"
    printf '../../journal\n' > "$2/commondir-worktree"
    [ "$(cat "$1/commondir" 2> /dev/null)" = . ] || { rm -rf "$1/commondir" && printf '.\n' > "$1/commondir"; }
    : > "$2/config.worktree"
    [ -f "$1/config" ] || : > "$1/config"
    [ -f "$1/config.worktree" ] || : > "$1/config.worktree"
}

# A container that runs holds the file itself, so a new one in its place would not reach it.
overwrite_file() {
    [ ! -L "$2" ] || rm "$2"
    cat "$1" > "$2"
    rm "$1"
}

copy_exclude() {
    [ -f "$1/info/exclude" ] && [ ! -L "$1/info/exclude" ] || return 0
    rm -f "$2/info/exclude"
    cp "$1/info/exclude" "$2/info/exclude"
}

# The settings an agent starts with, which it changes as it likes. IS_NEW=yes puts away what stands there, as it was not
# written by the journal. A repository inside this one is not looked into, as Git would start the programs it names.
write_agent_settings() {
    [ "${IS_NEW:-}" != yes ] || rm -rf "$2"
    [ ! -f "$2/config" ] || return 0
    mkdir -p "$2/hooks" "$2/info" "$2/objects" "$2/worktrees"
    copy_exclude "$1" "$2"
    cp "$1/journal/shared/config" "$2/config"
    git config --file "$2/config" diff.ignoreSubmodules dirty
    git config --file "$2/config" fetch.recurseSubmodules false
}

# Git takes the link shallow away once a repository has its whole history. Where an agent cut the history off after that,
# the others need to know it too, as the commits before it are not there.
link_shared_names() {
    local name
    if [ -f "$2/shallow" ] && [ ! -L "$2/shallow" ]; then
        cat "$2/shallow" "$1/shallow" 2> /dev/null | sort -u > "$1/shallow.new"
        mv "$1/shallow.new" "$1/shallow"
    fi
    for name in $LINKED_NAMES; do replace_link "$2/$name" "../$name"; done
}

replace_link() {
    [ "$(readlink "$1")" != "$2" ] || return 0
    rm -rf "$1"
    ln -s "$2" "$1"
}

# CHECKOUTS names those that work here, one to a line.
remove_old_agent_settings() {
    local folder
    find "$1" -mindepth 1 -maxdepth 1 -mtime "+$((SETTINGS_DAYS - 1))" | while IFS= read -r folder; do
        printf '%s\n' "${CHECKOUTS:-}" | grep -qxF -e "${folder##*/}" || rm -rf "$folder"
    done
}
