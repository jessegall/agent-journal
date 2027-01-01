#!/bin/sh
# Takes the files of an approved extension from the running journal, trusting none of them, and puts them in extensions/.
# Another extension may run in that journal, so every name is checked before it reaches a path or jq. Sourced by
# update.sh; needs jq, sha256_of of jq.sh.

# The most the journal may hand over: 14 MB and 2,000 files, plus the lines that name the extension.
MOST_EXTENSION_BYTES=14680064
MOST_EXTENSION_FILES=2000
EXTENSION_NAME_LINES=5

# Reads what the journal hands over into <folder>/received; fails when it refuses, cannot be asked or says too much:
#   receive_extension_files <version> <folder>
receive_extension_files() {
    local version=$1 folder=$2 bytes lines status
    mkdir -p "$folder"
    # What the journal says about a refusal or a fault goes beside the files, and both have a most.
    {
        {
            status=0
            run_stoppable run_in_app php artisan journal:extension-files "$version" \
                ${JOURNAL_EXTENSION_CHANGE_ID:+"$JOURNAL_EXTENSION_CHANGE_ID"} < /dev/null ||
                status=$?
            echo "$status" > "$folder/status"
        } 2>&1 1>&3 | head -c 4000 > "$folder/refusal"
    } 3>&1 | head -c $((MOST_EXTENSION_BYTES + 1)) > "$folder/received" || return 1
    bytes=$(wc -c < "$folder/received")
    [ "$bytes" -le "$MOST_EXTENSION_BYTES" ] || return 1
    [ "$(cat "$folder/status" 2> /dev/null)" = 0 ] || return 1
    lines=$(wc -l < "$folder/received")
    [ "$lines" -le $((MOST_EXTENSION_FILES + EXTENSION_NAME_LINES)) ]
}

# Writes the files of <folder>/received into <folder>/files and checks them; the names of the extension go into
# <folder>/package, key, domains, commit. Fails on anything that is not as it has to be:
#   unpack_extension_files <folder>
unpack_extension_files() {
    local folder=$1 tab name value
    tab=$(printf '\t')
    rm -rf "$folder/files"
    mkdir "$folder/files"
    : > "$folder/paths"
    while IFS="$tab" read -r name value; do
        case $name in
            @package | @key | @domains | @commit | @digest)
                [ ! -e "$folder/${name#@}" ] || return 1
                printf '%s' "$value" > "$folder/${name#@}" ;;
            @*) return 1 ;;
            *) unpack_extension_file "$folder" "$name" "$value" || return 1 ;;
        esac
    done < "$folder/received"
    check_extension_names "$folder" && check_capitals "$folder" && check_digest "$folder" && check_composer "$folder"
}

# Writes one file of the extension, as a new one.
unpack_extension_file() {
    local folder=$1 path=$2 content=$3 target
    is_plain_path "$path" || return 1
    target=$folder/files/$path
    [ ! -e "$target" ] || return 1
    mkdir -p "$(dirname "$target")" || return 1
    printf '%s' "$content" | base64 --decode > "$target" || return 1
    printf '%s\n' "$path" >> "$folder/paths"
}

# Only A-Z a-z 0-9 . _ - and /, no empty step, no . or .., and no step that begins with -.
is_plain_path() {
    local LC_ALL=C
    case $1 in '' | /* | */ | *//* | *[!A-Za-z0-9._/-]*) return 1 ;; esac
    case /$1/ in */./* | */../* | */-*) return 1 ;; esac
}

# Checks the form of each name the journal gave.
check_extension_names() {
    local folder=$1 package key domains commit digest
    package=$(cat "$folder/package" 2> /dev/null) || return 1
    key=$(cat "$folder/key" 2> /dev/null) || return 1
    domains=$(cat "$folder/domains" 2> /dev/null) || return 1
    commit=$(cat "$folder/commit" 2> /dev/null) || return 1
    digest=$(cat "$folder/digest" 2> /dev/null) || return 1
    is_package_name "$package" && are_domain_classes "$domains" && is_hex "$commit" 40 && is_hex "$digest" 64 &&
        is_key "$key"
}

# <maker>/<name> in small letters, each beginning with a letter or digit.
is_package_name() {
    local LC_ALL=C
    is_plain_path "$1" || return 1
    case $1 in */*/* | *[!a-z0-9_./-]*) return 1 ;; [a-z0-9]*/[a-z0-9]*) ;; *) return 1 ;; esac
}

is_key() {
    local LC_ALL=C
    case $1 in '' | [!a-z0-9]* | *[!a-z0-9-]*) return 1 ;; esac
    [ "${#1}" -le 200 ]
}

# Domain classes with a space between them, at least one.
are_domain_classes() {
    local classes=$1 class
    [ -n "$classes" ] || return 1
    case $classes in *[!A-Za-z0-9_\\\ ]*) return 1 ;; esac
    for class in $classes; do
        is_domain_class "$class" || return 1
    done
}

# Domain\<Name>\<Name>Domain, or <Extension>\<Name>\<Name>Domain, which may have its maker in front.
is_domain_class() {
    local LC_ALL=C rest=$1 name step count=0
    case $1 in 'Domain\'*'\'*Domain | *'\'*'\'*Domain) ;; *) return 1 ;; esac
    while :; do
        step=${rest%%'\'*}
        case $step in '' | *[!A-Za-z0-9]*) return 1 ;; esac
        count=$((count + 1))
        case $rest in *'\'*) rest=${rest#*'\'} ;; *) break ;; esac
    done
    case $1 in 'Domain\'*) [ "$count" -eq 3 ] ;; *) [ "$count" -eq 3 ] || [ "$count" -eq 4 ] ;; esac || return 1
    name=${1%'\'*}
    name=${name##*'\'}
    [ "${1##*'\'}" = "${name}Domain" ]
}

is_hex() {
    local LC_ALL=C
    case $1 in *[!0-9a-f]*) return 1 ;; esac
    [ "${#1}" -eq "$2" ]
}

# Two names that differ only in capitals are one name to a Mac, also the names of folders.
check_capitals() {
    local folder=$1 path
    while IFS= read -r path; do
        while :; do
            printf '%s\n' "$path"
            case $path in */*) path=${path%/*} ;; *) break ;; esac
        done
    done < "$folder/paths" | LC_ALL=C sort -u | LC_ALL=C tr 'A-Z' 'a-z' | LC_ALL=C sort | uniq -d > "$folder/twice"
    [ ! -s "$folder/twice" ]
}

# The digest of what came over, taken as the journal takes it of the files a user approved: it goes in the log and has
# to be the one the journal named.
check_digest() {
    local folder=$1 path size digest
    LC_ALL=C sort "$folder/paths" > "$folder/sorted"
    while IFS= read -r path; do
        size=$(wc -c < "$folder/files/$path")
        printf '%s\0%s\0' "$path" $((size))
        cat -- "$folder/files/$path"
    done < "$folder/sorted" > "$folder/stream"
    digest=$(sha256_of "$folder/stream")
    rm -f "$folder/stream"
    print_text update.extension_digest digest "$digest"
    [ "$digest" = "$(cat "$folder/digest")" ]
}

# The package the files say they are is the one the journal named, and it has the class of each domain.
check_composer() {
    local folder=$1 domain
    HOME=/dev/null jq -e --arg name "$(cat "$folder/package")" '.name == $name' "$folder/files/composer.json" > /dev/null 2>&1 ||
        return 1
    for domain in $(cat "$folder/domains"); do
        has_domain_file "$folder/files" "$domain" || return 1
    done
}

# The file of one domain class, and of the class that lists them for an extension of several: has_domain_file <files> <class>
has_domain_file() {
    local files=$1 class=$2 name extension
    name=${class##*'\'}
    case $class in
        'Domain\'*) [ -f "$files/src/$name.php" ] ;;
        *)
            extension=${class%'\'*'\'*}
            extension=${extension##*'\'}
            [ -f "$files/src/${extension}Extension.php" ] && [ -f "$files/domain/${name%Domain}/src/$name.php" ] ;;
    esac
}

# Whether installed.json names the package already, which would be an update of an extension.
is_installed_extension() {
    [ -f extensions/installed.json ] || return 1
    HOME=/dev/null jq -e --arg package "$1" 'any(.extensions[]; .package == $package)' extensions/installed.json > /dev/null 2>&1
}

# Builds the new extensions folder beside the old one and takes its place; the old one stays in
# <folder>/previous-extensions: place_extension <folder> <version>
place_extension() {
    local folder=$1 version=$2 new=$1/extensions-new package maker
    package=$(cat "$folder/package")
    maker=${package%/*}
    rm -rf "$new"
    mkdir -p "$new" || return 1
    if [ -d extensions ]; then
        cp -R extensions/. "$new/" || return 1
    else
        : > "$folder/no-extensions"
    fi
    rm -rf "$new/$package"
    mkdir -p "$new/$maker" && mv "$folder/files" "$new/$package" || return 1
    write_installed_list "$folder" "$new" "$version" || return 1
    replace_extensions "$folder" "$new"
}

# Builds the extensions folder without the package of <folder>/package and takes its place; the old one stays in
# <folder>/previous-extensions: drop_extension <folder>
drop_extension() {
    local folder=$1 new=$1/extensions-new package list
    package=$(cat "$folder/package")
    rm -rf "$new"
    mkdir -p "$new" && cp -R extensions/. "$new/" || return 1
    rm -rf "$new/$package"
    rmdir "$new/${package%/*}" 2> /dev/null || :
    list=$new/installed.json
    HOME=/dev/null jq --arg package "$package" '.extensions |= map(select(.package != $package))' "$list" > "$list.new" &&
        mv -f "$list.new" "$list" || return 1
    replace_extensions "$folder" "$new"
}

# Puts the new folder in the place of extensions/: replace_extensions <folder> <new extensions folder>
replace_extensions() {
    local folder=$1 new=$2
    # The build copies the folder with its modes, and the app's programs are no root.
    chmod -R a+rX "$new" || return 1
    mkdir -p "$folder/previous-extensions"
    if [ -d extensions ]; then
        mv extensions "$folder/previous-extensions/extensions" || return 1
    fi
    mv "$new" extensions
}

# Writes installed.json with the extension in it: write_installed_list <folder> <new extensions folder> <version>
write_installed_list() {
    local folder=$1 new=$2 version=$3 list=$2/installed.json
    [ -f "$list" ] || HOME=/dev/null jq -n '{extensions: []}' > "$list"
    # An entry an earlier journal wrote names its one domain alone; it gets a list as the others have.
    HOME=/dev/null jq --arg package "$(cat "$folder/package")" --arg domains "$(cat "$folder/domains")" --arg version "$version" \
        --arg commit "$(cat "$folder/commit")" --arg digest "$(cat "$folder/digest")" \
        '.extensions |= (map(select(.package != $package) |
            if has("domain") then . + {domains: [.domain]} | del(.domain) else . end) +
            [{package: $package, domains: ($domains | split(" ")), version: $version, commit: $commit, digest: $digest, leftOut: ""}])' \
        "$list" > "$list.new" && mv -f "$list.new" "$list"
}

# Puts the extensions folder of before back; nothing when it was never taken over: restore_extensions <folder>
restore_extensions() {
    local folder=$1
    if [ -d "$folder/previous-extensions/extensions" ]; then
        rm -rf extensions && mv "$folder/previous-extensions/extensions" extensions || return 1
    elif [ -f "$folder/no-extensions" ]; then
        rm -rf extensions || return 1
    fi
}
