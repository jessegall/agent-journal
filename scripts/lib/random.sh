#!/bin/sh
# Shared by the project's shell scripts: random values for keys and passwords, read from the system's random bytes.
#   . scripts/lib/random.sh

# Prints the given number of random bytes as hexadecimal text: random_hex 16
random_hex() {
    head -c "$1" /dev/urandom | od -An -tx1 | tr -d ' \n'
    echo
}

# Prints the given number of random bytes in base64, as Laravel's application key wants them: random_base64 32
random_base64() {
    head -c "$1" /dev/urandom | base64 | tr -d '\n'
    echo
}
