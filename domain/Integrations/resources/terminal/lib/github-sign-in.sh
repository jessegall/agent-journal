# The sign-in of the GitHub command line on this machine, which the journal puts in the line someone runs to take it over.
# It is read from GitHub, so the updater never looks for it.

# One line with the user name and no server when gh is signed in.
list_sign_ins() {
    local username
    ! username=$(gh api user --jq .login 2> /dev/null) || printf '%s\t\n' "$username"
}

# Prints the token, of the one account gh uses.
print_key() {
    gh auth token
}
