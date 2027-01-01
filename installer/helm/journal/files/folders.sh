#!/bin/sh
# Prepares the runtime pod's volumes before its services start: the folders they mount, the credential store's own
# folders for its user, and the address agents' containers reach the journal at.
set -eu

main() {
    make_folders
    hand_credential_folders
    write_web_address
}

make_folders() {
    local path
    for path in accounts session-skills driver-stdio uploads artifacts artifact-releases shared-copies artifact-work projects project-docker backups/projects output/terminal-work exports; do
        mkdir -p "/work/$path"
    done
    mkdir -p /installation/reset /installation/resources /installation/github-cli /installation/requests /installation/reports /installation/tunnel-switch
    install -d -o 65534 -g 65534 -m 0700 /work/tunnel-control
    # Both sockets stand where every pod of the journal reaches them; one left by the last start is not one to wait for.
    mkdir -p /installation/sockets/credentials /installation/sockets/agent-docker
    rm -f /installation/sockets/credentials/*.sock /installation/sockets/agent-docker/*.sock
    chmod 0700 /work/output
    # The connection service runs as its own user and writes this folder alone.
    mkdir -p /work/machine-data
    chown 65534:65534 /work/machine-data
}

# The credential store runs as its own user, so it owns its sealed folder and its socket's folder.
hand_credential_folders() {
    chown 10020:10020 /sealed /run/journal-credentials
    chmod 0700 /sealed
    chmod 0755 /run/journal-credentials
}

# Agents' containers know the journal by an address, never a cluster name, so the web Service's address is kept.
write_web_address() {
    local address
    address=$(getent ahostsv4 web | sed -n '1s/ .*//p')
    [ -n "$address" ] || return 1
    printf '%s\n' "$address" > /run/journal-network/web
}

main "$@"
