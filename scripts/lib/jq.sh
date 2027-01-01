#!/bin/sh
# Brings jq where a machine lacks it: the pinned release for this system, checked against its digest. Sourced by the
# installer and by a folder's link line, which both draw the journal's screens with it.

# The screens need jq; a machine without it gets the pinned release for its system, checked by its digest, for this run.
provide_jq() {
    local asset sum
    command -v jq >/dev/null 2>&1 && return 0
    asset=$(jq_asset) || return 0
    sum=$(jq_sum "$asset")
    mkdir -p "$1/bin"
    curl -fsSL --retry 3 --connect-timeout 15 "https://github.com/jqlang/jq/releases/download/jq-1.7.1/$asset" -o "$1/bin/jq" ||
        return 0
    chmod 700 "$1/bin/jq"
    if [ "$(sha256_of "$1/bin/jq")" != "$sum" ] || ! HOME=/dev/null "$1/bin/jq" --version > /dev/null 2>&1; then
        rm -f "$1/bin/jq"
        return 0
    fi
    echo "$1/bin"
}

# The name of jq's release file for this system; none for a system it has no file for.
jq_asset() {
    local system machine
    case "$(uname -s)" in Linux) system=linux ;; Darwin) system=macos ;; *) return 1 ;; esac
    case "$(uname -m)" in x86_64 | amd64) machine=amd64 ;; aarch64 | arm64) machine=arm64 ;; *) return 1 ;; esac
    echo "jq-$system-$machine"
}

# The SHA-256 sum jq 1.7.1 publishes for the release file.
jq_sum() {
    case "$1" in
    jq-linux-amd64) echo 5942c9b0934e510ee61eb3e30273f1b3fe2590df93933a93d7c58b81d19c8ff5 ;;
    jq-linux-arm64) echo 4dd2d8a0661df0b22f1bb9a1f9830f06b6f3b8f7d91211a1ef5d7c4f06a8b4a5 ;;
    jq-macos-amd64) echo 4155822bbf5ea90f5c79cf254665975eb4274d426d0709770c21774de5407443 ;;
    jq-macos-arm64) echo 0bbe619e663e0de2c550be2fe0d240d076799d6f8a652b70fa04aea8a8362e8a ;;
    esac
}

# The SHA-256 sum of a file, with the tool this system has.
sha256_of() {
    if command -v sha256sum >/dev/null 2>&1; then
        sha256sum "$1" | cut -d ' ' -f 1
    else
        shasum -a 256 "$1" | cut -d ' ' -f 1
    fi
}
