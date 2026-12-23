# Digests in the one form the journal compares, on macOS and Linux.

# The SHA-256 digest of what comes in, as 64 hexadecimal characters.
sha256_of() {
    if command -v sha256sum > /dev/null 2>&1; then
        sha256sum | cut -c1-64
    else
        shasum -a 256 | cut -c1-64
    fi
}

# The digest of every file of the installed client, in the order of their names, so the journal sees whether they are its
# own; nothing for a client that no release installed.
print_client_digest() {
    [ -f "$1/repository" ] || return 0
    (
        cd "$1" || exit 0
        find . -type f ! -path ./repository ! -path ./branch ! -path ./refused-commit | LC_ALL=C sort |
            while IFS= read -r file; do cat "$file"; done
    ) | sha256_of
}
