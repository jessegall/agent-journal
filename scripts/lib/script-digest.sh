# What the scripts of the journal hold, as one number: a service on the machine goes on with the new ones once it changes.

# The digest of every script in the folder of scripts and of the parts of the installer they use.
print_script_digest() {
    cat "$1"/*.sh "$1"/lib/*.sh "$1"/../installer/lib/*.sh 2> /dev/null | cksum
}
