# What the journal command prints when somebody asks for its help or version.

# Shows the help or the version when a word asks for it, and ends: asking never starts a chat. The project tools and the
# started agents have a help of their own.
show_help() {
    local word
    case "${1:-}" in tools | agents) return 0 ;; esac
    for word in "$@"; do
        case "$word" in
            -h | --help) print_help && exit 0 ;;
            -v | -V | --version) print_version && exit 0 ;;
        esac
    done
}

# The files of the journal this command runs from, which stand in a folder named after their commit.
print_version() {
    print_text launcher.version version "$(printf '%.7s' "${JOURNAL_BUNDLE##*/}")"
}

print_help() {
    print_text launcher.help.start
    print_text launcher.help.driver
    print_text launcher.help.chat
    print_text launcher.help.settings
    print_text launcher.help.updates
    print_text launcher.help.switch_key
    print_text launcher.help.tools
    print_text launcher.help.words
}
