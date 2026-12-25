# The sign-in of the ngrok program on this machine. The journal puts it in the line someone runs to take it over; the
# updater only lists it. Sourced after resources/sign-ins/lib/config-folder.sh.

# One line when there is a key, with a user name and a server that are both empty: ngrok keeps neither.
list_sign_ins() {
    [ -z "$(print_key 1)" ] || printf '\t\n'
}

# Prints the key, the only one there can be: print_key 1
print_key() {
    local file
    for file in "$(print_config_folder)/ngrok/ngrok.yml" "$HOME/.ngrok2/ngrok.yml"; do
        [ -r "$file" ] || continue
        read_authtoken "$file"
        return
    done
}

# The authtoken of a settings file, with or without quotes; it stands at the top of an older file, and below agent in a
# newer one.
read_authtoken() {
    sed -n "s/^[[:space:]]*authtoken:[[:space:]]*[\"']\{0,1\}\([A-Za-z0-9_]\{1,\}\)[\"']\{0,1\}[[:space:]]*\(#.*\)\{0,1\}\$/\1/p" \
        "$1" | sed -n 1p
}
