# The screens of Claude Code the journal answers, by the text of the line it chooses. Both belong to a session another
# account started: the account the user signed in with goes on in a copy.

# The pattern of the line to choose on this screen, nothing for a screen it leaves alone. Claude draws a line above such a
# screen, and its last line says how to answer. What an agent wrote above it never counts: print_screen_choice <screen>
print_screen_choice() {
    local shown
    shown=$(printf '%s\n' "$1" | sed -n '1h;1!H;/▔▔▔/h;${x;p;}')
    case $(printf '%s\n' "$shown" | tail -n 1) in 'enter to confirm'*) ;; *) return 0 ;; esac
    case $shown in
        *'Copy this session to Claude Desktop'*) ;;
        *'Copy this session to '*) printf '^Continue$\n' ;;
        *'This session belongs to another account'*) printf '^Copy to .+ and continue$\n' ;;
    esac
}
