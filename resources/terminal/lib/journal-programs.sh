# Puts the journal's docker before the machine's own on the path, which marks what a command starts in a container. Where
# there is no docker, a script has to see that.
add_programs() {
    local folder="${JOURNAL_BUNDLE:-/usr/local/share/journal}/programs"
    [ -x "$folder/docker" ] && command -v docker > /dev/null 2>&1 || return 0
    case ":$PATH:" in *":$folder:"*) ;; *) PATH=$folder:$PATH ;; esac
}
