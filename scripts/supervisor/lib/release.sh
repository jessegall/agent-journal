#!/bin/sh
# Fetches only the enrolled branch and stages its ordinary build inputs.

check_release() (
    local repository branch git_binary commit installed staging previous tree mode type object name tab destination
    [ -e "$base/repository" ] || return 0
    require_private_script "$base/lib/release.sh"
    repository=$(read_setting "$base/repository") || return
    branch=$(read_setting "$base/branch") || return
    git_binary=$(read_setting "$instance/git") || return
    require_executable "$git_binary"
    case "$repository" in
        https://?*/*) ;;
        *) return 1 ;;
    esac
    case "$repository" in *[!a-zA-Z0-9._:/-]* | *://-* | *//../* | */../*) return 1 ;; esac
    case "$branch" in '' | -* | *[!a-zA-Z0-9./_-]*) return 1 ;; esac
    release_git check-ref-format "refs/heads/$branch" || return
    commit=$(enrolled_tip) || return
    installed=$(read_setting "$state/installed-commit") || return
    [ "$commit" != "$installed" ] || return 0
    [ ! -e "$state/failed-$commit" ] || return 0
    [ ! -e "$state/development" ] || return 0

    staging=$(mktemp -d "$instance/release.XXXXXXXX") || return
    trap 'rm -rf "$staging"' EXIT
    release_git init --bare "$staging/git" >/dev/null || return
    release_git --git-dir "$staging/git" fetch --no-tags --no-recurse-submodules "$repository" "$commit" || return
    [ "$(release_git --git-dir "$staging/git" rev-parse --verify 'FETCH_HEAD^{commit}')" = "$commit" ] || return 1
    [ "$(enrolled_tip)" = "$commit" ] || return 1
    stage_inputs || return
    build_runtime || return
    prepare_release || return
    reconcile_release
)

release_git() {
    env -i PATH=/usr/bin:/bin HOME="$instance" GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null \
        GIT_TERMINAL_PROMPT=0 "$git_binary" -c protocol.allow=never -c protocol.https.allow=always "$@"
}

enrolled_tip() {
    local result commit ref
    ref=refs/heads/$branch
    result=$(release_git ls-remote --exit-code --refs "$repository" "$ref") || return
    commit=${result%%"$(printf '\t')"*}
    [ "$result" = "$commit$(printf '\t')$ref" ] || return 1
    case "$commit" in '' | *[!0-9a-f]*) return 1 ;; esac
    [ "${#commit}" -eq 40 ] || [ "${#commit}" -eq 64 ] || return
    printf '%s\n' "$commit"
}

stage_inputs() {
    local tree mode type object name tab destination
    tree=$staging/tree
    tab=$(printf '\t')
    release_git --git-dir "$staging/git" ls-tree -r --full-tree "$commit" > "$tree" || return
    mkdir "$staging/code" || return
    while IFS="$tab" read -r mode name; do
        case "$name" in
            '' | /* | *[!a-zA-Z0-9_./-]* | ../* | */../* | */.. | */./* | *//* ) return 1 ;;
        esac
        case "$mode" in
            '100644 blob '* | '100755 blob '*) ;;
            *) return 1 ;;
        esac
        case "$name" in
            app/* | bootstrap/* | config/* | database/* | domain/* | lang/* | packages/* | public/* | resources/* | routes/* | artisan | composer.json | composer.lock | package.json | package-lock.json | tsconfig.json | vite.config.ts | vite.domains.ts) ;;
            *) continue ;;
        esac
        case "$name" in
            .env | */.env | */.env.* | */.git | */.git/* | */.docker/* | */Dockerfile) continue ;;
        esac
        object=${mode##* }
        case "$object" in '' | *[!0-9a-f]*) return 1 ;; esac
        destination=$staging/code/$name
        [ ! -e "$destination" ] || return 1
        mkdir -p "$(dirname "$destination")" || return
        release_git --git-dir "$staging/git" cat-file blob "$object" > "$destination" || return
        printf '%s\t%s\n' "$object" "$name" >> "$staging/inputs" || return
    done < "$tree"
    [ -s "$staging/inputs" ]
}

build_runtime() {
    local service policy recipe files input expected image
    [ -d "$base/builds" ] || return 1
    require_private_folder "$base/builds"
    mkdir "$staging/images" || return
    for service in app share web; do
        policy=$base/builds/$service
        require_private_folder "$policy"
        recipe=$policy/Dockerfile
        files=$policy/inputs
        require_private_file "$recipe"
        require_private_file "$files"
        input=$(build_input_id "$files" "$recipe") || return
        expected=$(read_setting "$state/build-$service") || return
        if [ "$input" = "$expected" ]; then
            image=$(read_setting "$state/image-$service") || return
        else
            image=$(build_image "$service" "$recipe" "$files") || return
        fi
        case "$image" in sha256:*) container_id "${image#sha256:}" || return 1 ;; *) return 1 ;; esac
        printf '%s\n%s\n' "$image" "$input" > "$staging/images/$service" || return
    done
}

build_input_id() {
    local files=$1 recipe=$2
    {
        cksum < "$recipe"
        awk 'FNR == NR { included[$0] = 1; next }
            { for (path in included) if ($2 == path || index($2, path "/") == 1) { print; break } }
        ' "$files" "$staging/inputs"
    } | shasum -a 256 | cut -d ' ' -f 1
}

build_image() {
    local service=$1 recipe=$2 files=$3 context name object path
    context=$staging/context-$service
    mkdir "$context" || return
    while IFS="$(printf '\t')" read -r object name; do
        while IFS= read -r path; do
            case "$name" in
                "$path" | "$path"/*)
                    mkdir -p "$context/$(dirname "$name")" || return
                    cp "$staging/code/$name" "$context/$name" || return
                    break
                    ;;
            esac
        done < "$files"
    done < "$staging/inputs"
    cp "$recipe" "$context/Dockerfile" || return
    docker_on_host build --quiet --file "$context/Dockerfile" "$context"
}
