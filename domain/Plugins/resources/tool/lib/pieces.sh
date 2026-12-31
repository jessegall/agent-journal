# What the scripts of the tool container share: a value too long for one variable stands in several, such as INPUT_0 and INPUT_1.

# Prints the pieces under the name after each other.
print_pieces() {
    local number=0 piece
    eval "piece=\${$1_0:-}"

    while [ -n "$piece" ]; do
        printf '%s' "$piece"
        number=$((number + 1))
        eval "piece=\${$1_$number:-}"
    done
}
