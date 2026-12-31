#!/bin/sh
# Copies into the folder given what the browser and PHP read, each file at its own path: the files of their packages,
# the libraries those link, the ones NSS opens by name, and the fonts.
set -eu

list_package_files() {
    local package
    for package in chromium-headless-shell chromium-common fonts-liberation fonts-droid-fallback fonts-noto-color-emoji fontconfig-config; do
        dpkg -L "$package"
    done
}

list_named_files() {
    find /usr/lib/*-linux-gnu/nss /usr/lib/*-linux-gnu/libsoftokn3.so /usr/lib/*-linux-gnu/libfreebl*.so \
        /usr/lib/*-linux-gnu/libnss3.so /etc/fonts /usr/share/fontconfig /var/cache/fontconfig 2>/dev/null || :
}

list_files() {
    local path
    {
        list_package_files
        list_named_files
    } | while IFS= read -r path; do
        case "$path" in
            /usr/share/doc/* | /usr/share/man/* | /usr/share/lintian/*) ;;
            # Checks a graphics driver's calls for who develops one.
            */libVkLayer_khronos_validation.so) ;;
            *) [ -f "$path" ] || [ -L "$path" ] && printf '%s\n' "$path" ;;
        esac
    done
}

# Every library a program among the files links, and what a link to it points at.
list_libraries() {
    local path library first arrow rest
    while IFS= read -r path; do
        ldd "$path" 2>/dev/null || :
    done < "$1" | while read -r first arrow library rest; do
        [ "$arrow" = '=>' ] && [ -f "$library" ] && printf '%s\n%s\n' "$library" "$(readlink -f "$library")"
    done | sort -u
}

main() {
    local kept="$1" files
    files=$(mktemp "${TMPDIR:-/tmp}/journal.XXXXXX")
    fc-cache -f >/dev/null
    list_files > "$files"
    readlink -f /usr/bin/php >> "$files"
    list_libraries "$files" >> "$files"
    mkdir -p "$kept"
    # Debian's /lib is a link to /usr/lib: a file is kept under /usr, so no folder takes the link's place.
    sort -u "$files" | sed 's|^/lib/|/usr/lib/|; s|^/lib64/|/usr/lib64/|' | while IFS= read -r path; do
        [ -e "$path" ] || [ -L "$path" ] || continue
        mkdir -p "$kept${path%/*}"
        cp -a "$path" "$kept$path"
    done
    # PHP is reached through links of the system that installed it, so the program itself takes their place.
    cp -L /usr/bin/php "$kept/usr/bin/php"
}

main "$@"
