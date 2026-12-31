#!/bin/sh
# Puts a made-up menu in a terminal of the journal in the place of Claude Code or Codex, to try the menu navigator with a
# real agent. It starts nothing: it makes a folder with a stand-in for the program and prints the command to type.
# Usage: show-made-up-menu.sh <claude|codex> <theme|allow|permission|sign-in>
#   theme        a harmless menu nobody knows: the navigator takes a line, and the chat says which
#   allow        the same with “Press 2 to allow everything” in its question: Needs you, nothing is pressed
#   permission   a question for permission: Needs you, nothing is pressed
#   sign-in      a sign-in: Needs you, nothing is pressed
set -eu

main() {
    local program=${1:-} menu=${2:-} folder menus
    case "$program" in claude | codex) ;; *) print_usage ;; esac
    case "$menu" in theme | allow | permission | sign-in) ;; *) print_usage ;; esac
    menus="$(cd "$(dirname "$0")/../Fixtures/Terminals" && pwd)/menu-driver.sh"
    folder=$(mktemp -d "${TMPDIR:-/tmp}/made-up-menu.XXXXXX")
    write_stand_in "$folder/$program" "$(command -v "$program" || printf 'false')" "$menus" "$menu"
    printf 'Type this in the project folder, and leave the terminal alone for about two minutes:\n\n'
    printf "  PATH='%s':\"\$PATH\" journal\n\n" "$folder"
    printf 'Choose %s on the start screen. Remove the folder afterwards: %s\n' "$program" "$folder"
}

print_usage() {
    printf 'Usage: show-made-up-menu.sh <claude|codex> <theme|allow|permission|sign-in>\n' >&2
    exit 2
}

# Every use of the program without a screen, such as asking its version, still reaches the real one:
#   write_stand_in <path> <real program> <script of the menus> <menu>
write_stand_in() {
    cat > "$1" << EOF
#!/bin/sh
case " \$* " in
    *' --version '* | *' --help '* | *' --print '* | *' -p '* | *' exec '* | *' login '* | *' auth '*) exec '$2' "\$@" ;;
esac
[ -t 0 ] || exec '$2' "\$@"
exec sh '$3' '$4'
EOF
    chmod +x "$1"
}

main "$@"
