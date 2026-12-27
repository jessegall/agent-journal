# Packs only the selected ignored files and installs them outside Git.

safe_private_path() {
    local root=$1 path=$2 parent
    case "/$path/" in
        //* | *//* | */../* | */./* | */.git/* | */.journal/* | *\\*) return 1 ;;
    esac
    [ ! -L "$root/$path" ] || return 1
    while [ "${path#*/}" != "$path" ]; do
        parent=${path%%/*}
        root="$root/$parent"
        [ ! -L "$root" ] || return 1
        path=${path#*/}
    done
}

pack_private_files() (
    local root=$1 paths=$2 bundle=$3 path size total=0 draft
    umask 077
    draft="$bundle.next"
    trap 'rm -f -- "$draft"' 0
    : > "$draft"
    while IFS= read -r path; do
        [ -n "$path" ] || return 1
        safe_private_path "$root" "$path" || return 1
        [ -f "$root/$path" ] && [ -r "$root/$path" ] || return 1
        bundle_git -C "$root" check-ignore -q -- "$path" || return 1
        size=$(wc -c < "$root/$path") || return 1
        total=$((total + size))
        [ "$total" -le 12582912 ] || return 1
        printf '%s\t' "$path" >> "$draft" || return 1
        base64 < "$root/$path" | tr -d '\n' >> "$draft" || return 1
        printf '\n' >> "$draft" || return 1
    done <<PATHS
$paths
PATHS
    mv -f "$draft" "$bundle"
)

install_private_files() (
    local root=$1 archive=$2 allowed=$3 row path value separator temporary
    separator=$(printf '\t')
    umask 077
    while IFS= read -r row; do
        path=${row%%"$separator"*}
        [ "$path" != "$row" ] && grep -qxF -- "$path" "$allowed" || return 1
        safe_private_path "$root" "$path" || return 1
        bundle_git -C "$root" check-ignore -q -- "$path" || return 1
    done < "$archive"
    while IFS= read -r row; do
        path=${row%%"$separator"*}
        value=${row#*"$separator"}
        mkdir -p -- "$(dirname "$root/$path")" || return 1
        temporary=$(mktemp "$(dirname "$root/$path")/.journal-private.XXXXXX") || return 1
        if printf '%s' "$value" | openssl base64 -A -d > "$temporary"; then
            mv -f -- "$temporary" "$root/$path" || return 1
        else
            rm -f -- "$temporary"
            return 1
        fi
    done < "$archive"
)
