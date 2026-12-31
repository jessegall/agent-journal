#!/bin/sh
# Writes a stand-in for each program of an image, which notes its start in the file HOOK_PROGRAMS names and then becomes
# the real one: write-counting-programs.sh <folder>
set -eu

main() {
    local folder real name
    mkdir -p "$1"
    for folder in /usr/local/bin /usr/bin /bin /usr/local/sbin /usr/sbin /sbin; do
        for real in "$folder"/*; do
            name=${real##*/}
            [ -x "$real" ] && [ ! -d "$real" ] && [ ! -e "$1/$name" ] || continue
            case "$name" in sh | dash | bash) continue ;; esac
            printf '#!/bin/sh\n[ -z "${HOOK_PROGRAMS:-}" ] || echo "%s" >> "$HOOK_PROGRAMS"\nexec "%s" "$@"\n' \
                "$name" "$real" > "$1/$name"
        done
    done
    chmod -R a+rx "$1"
}

main "$@"
