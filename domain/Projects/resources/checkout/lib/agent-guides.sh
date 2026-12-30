# Copies the ignored guides declared by the drivers. A children rule lists the names or glob patterns to leave out.
# Terminal copies clean ignored generated skills from the source. Docker copies clean the destination after copying
# a guide folder by child.
copy_agent_guides() {
    local source=$1 target=$2 guides=$3 mode=$4 action path excluded child clean_copy=no
    if [ "$mode" = terminal ]; then
        remove_journal_skills "$source" "$guides" ignored
    fi
    while read -r action path excluded; do
        case "$action" in
            copy) copy_missing_guide "$source" "$path" "$target" ;;
            children)
                [ -d "$source/$path" ] || continue
                mkdir -p "$target/$path"
                for child in "$source/$path"/*; do
                    if ! is_excluded_guide "${child##*/}" "$excluded"; then
                        copy_missing_guide "$source" "$path/${child##*/}" "$target"
                    fi
                done
                clean_copy=yes
                ;;
        esac
    done <<EOF
$guides
EOF
    if [ "$mode" = checkout ] && [ "$clean_copy" = yes ]; then
        remove_journal_skills "$target" "$guides" all
    fi
}

# Whether the child's name matches an exclusion supplied with its folder.
is_excluded_guide() (
    local pattern
    set -f
    for pattern in $2; do
        case "$1" in $pattern) return 0 ;; esac
    done
    return 1
)

# Takes away generated skills from the declared skill roots. In a source checkout, only ignored directories may go.
remove_journal_skills() {
    local root=$1 guides=$2 mode=$3 action path unused folder
    while read -r action path unused; do
        [ "$action" = skills ] || continue
        for folder in "$root/$path"/journal-*; do
            if [ "$mode" = all ]; then
                rm -rf "$folder"
            elif [ -d "$folder" ] && git -C "$root" check-ignore -q "${folder#"$root"/}" 2> /dev/null; then
                rm -rf "$folder"
            fi
        done
    done <<EOF
$guides
EOF
}

# Copies an ignored path when the destination does not already have it.
copy_missing_guide() {
    if [ -e "$1/$2" ] && [ ! -e "$3/$2" ] && git -C "$1" check-ignore -q "$2" 2> /dev/null; then
        cp -R "$1/$2" "$3/$2"
    fi
}
