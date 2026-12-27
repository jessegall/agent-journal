#!/bin/sh
# The programs that run agents: which of them a machine has, and how a missing one gets there.

# Each program as its provider, the name of the program and the address of the installer its maker gives.
print_drivers() {
    cat << 'DRIVERS'
@DRIVERS@
DRIVERS
}

installed_drivers() {
    local provider executable address
    print_drivers | while IFS=' ' read -r provider executable address; do
        ! command -v "$executable" > /dev/null 2>&1 || printf '%s\n' "$provider"
    done
}

# Gets the program of the provider with the installer of its maker, when this machine lacks it.
install_missing_driver() {
    local wanted=$1 folder=$2 provider executable address
    ! installed_drivers | grep -qxF "$wanted" || return 0
    print_drivers | while IFS=' ' read -r provider executable address; do
        [ "$provider" = "$wanted" ] || continue
        printf 'Installing %s\n' "$executable"
        curl -q -fsSL --proto '=https' --max-time 60 "$address" > "$folder/install-driver.sh" || return 1
        if command -v bash > /dev/null 2>&1; then
            bash "$folder/install-driver.sh" < /dev/null || return 1
        else
            sh "$folder/install-driver.sh" < /dev/null || return 1
        fi
    done || return 1
    rm -f -- "$folder/install-driver.sh"
    installed_drivers | grep -qxF "$wanted"
}
