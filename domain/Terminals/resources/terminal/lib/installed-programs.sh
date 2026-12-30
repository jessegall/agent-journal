# The programs that run agents which the journal command may offer: those this machine has.

print_drivers() {
    cat "$JOURNAL_BUNDLE/drivers"
}

# Prints the installed providers, apart by commas; a named one that is missing, or none at all, is refused in words:
# offer_installed_programs [named provider]
offer_installed_programs() {
    local named=${1:-} installed
    installed=$(installed_drivers | tr '\n' ',')
    installed=${installed%,}
    if [ -z "$installed" ]; then
        print_text launcher.no_program >&2
        print_installers >&2
        return 2
    fi
    if [ -n "$named" ] && is_provider "$named" && ! installed_drivers | grep -qxF "$named"; then
        print_text launcher.not_installed program "$named" >&2
        print_installers "$named" >&2
        return 2
    fi
    printf '%s\n' "$installed"
}

is_provider() {
    print_drivers | grep -q "^$1 "
}

# The command that installs each program, or only the named one.
print_installers() {
    local provider executable address
    print_drivers | while IFS=' ' read -r provider executable address; do
        [ -z "${1:-}" ] || [ "$provider" = "$1" ] || continue
        print_text launcher.install_with program "$executable" command "curl -fsSL $address | sh"
    done
}
