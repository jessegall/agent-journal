# The sign-ins of the tunler program on this machine. The journal puts it in the line someone runs to take one over; the
# updater only lists them. Sourced after resources/sign-ins/lib/config-folder.sh.

# One line for each: the user name and the server, with a tab between them.
list_sign_ins() {
    read_tunler_file name
}

# Prints the key of the sign-in on that line of the list: print_key <line>
print_key() {
    read_tunler_file key | sed -n "$1p"
}

# One value of each sign-in, in the order of the file; nothing for one whose name, server or key is not written as the
# program writes them, so no line ever holds more than that: read_tunler_file <name|key>
read_tunler_file() {
    local file
    file=$(print_config_folder)/tunler/config.json
    [ -r "$file" ] && command -v jq > /dev/null 2>&1 || return 0
    # shellcheck disable=SC2016
    HOME=/dev/null jq -r --arg value "$1" '
        (.hosts // {}) | to_entries[]
        | {server: .key, user: (.value.user // .value.email // ""), key: (.value.secret // "")}
        | select(.server | test("\\A[A-Za-z0-9.-]{1,253}\\z"))
        | select(.user | test("\\A[A-Za-z0-9._@+-]{1,64}\\z"))
        | select(.key | test("\\A[!-~]{1,255}\\z"))
        | if $value == "key" then .key else "\(.user)\t\(.server)" end
    ' "$file" 2> /dev/null || :
}
