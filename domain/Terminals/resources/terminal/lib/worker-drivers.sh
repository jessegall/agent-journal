# The programs of the providers, written into the worker as the journal serves it.

# Each program as its provider, the name of the program and the address of the installer its maker gives.
print_drivers() {
    cat << 'DRIVERS'
@DRIVERS@
DRIVERS
}
