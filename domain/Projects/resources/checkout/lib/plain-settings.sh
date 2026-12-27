# The settings of a repository that start no program: how it stores its files, its remotes and branches, and who commits.
# Sourced by the containers of a project, for the settings of each agent, and by the terminals, for a repository that an
# agent made on the user's machine.
PLAIN_CORE='core\.(repositoryformatversion|bare|filemode|logallrefupdates|ignorecase|precomposeunicode|symlinks|autocrlf|eol)'
PLAIN_NAMES='extensions\.(objectformat|refstorage)|init\.defaultbranch|user\.(name|email)|submodule\..*\.(url|active)'
PLAIN_REMOTES='remote\..*\.(url|pushurl|fetch|push|prune|tagopt)|branch\..*\.(remote|merge|rebase|journalbase)'
PLAIN_LINES_LIMIT=1000

# Writes the plain settings of a file into a new one: copy_plain_settings <settings> <new file>
copy_plain_settings() {
    local name value tab
    tab=$(printf '\t')
    rm -rf "$2" && : > "$2" || return 1
    [ -f "$1" ] && [ ! -L "$1" ] || return 0
    # Each name and its value come on one line, with a tab between them.
    (cd / && git config --no-includes --file "$1" --null --list 2> /dev/null) | tr '\n\0' '\t\n' |
        grep -E "^($PLAIN_CORE|$PLAIN_NAMES|$PLAIN_REMOTES)$tab" | head -n "$PLAIN_LINES_LIMIT" |
        while IFS=$tab read -r name value; do
            (cd / && git config --file "$2" --add "$name" "$value")
        done
}
