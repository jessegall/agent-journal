#!/bin/sh
set -eu

commit_all() {
    bundle_git -C "$1" add -A
    bundle_git -C "$1" -c user.name=Journal -c user.email=journal@example.test commit --quiet -m "$2"
}

new_project() {
    bundle_git init --quiet -b main owner
    printf 'start\n' > owner/work.txt
    commit_all owner start
}

round_trip() {
    local start
    new_project
    start=$(bundle_git -C owner rev-parse HEAD)
    bundle_git -C owner switch --quiet -c secret
    printf 'local\n' > owner/.env
    commit_all owner secret
    bundle_git -C owner switch --quiet main
    printf 'parent changes\n' > owner/work.txt
    commit_all owner parent

    pack_branch_bundle owner "$start" journal/agent "$PWD/out.bundle" .env
    unpack_branch_bundle "$PWD/out.bundle" journal/agent machine .env
    [ "$(cat machine/work.txt)" = start ]
    printf 'agent changes\n' > machine/work.txt
    commit_all machine agent
    pack_branch_bundle machine '' journal/agent "$PWD/back.bundle" .env
    accept_branch_bundle "$PWD/back.bundle" journal/agent owner .env
    accept_branch_bundle "$PWD/back.bundle" journal/agent owner .env
}

incremental_round_trip() {
    local start returned
    new_project
    start=$(pack_branch_bundle owner '' journal/agent "$PWD/out.bundle" .env)
    store_branch_bundle "$PWD/out.bundle" journal/agent "$PWD/store.git" "$start"
    unpack_branch_bundle "$PWD/out.bundle" journal/agent machine .env
    printf 'agent changes\n' > machine/work.txt
    commit_all machine agent

    pack_branch_bundle machine '' journal/agent "$PWD/next.bundle" .env "$start"
    if inspect_branch_bundle "$PWD/next.bundle" journal/agent .env; then
        return 2
    fi
    returned=$(inspect_branch_bundle "$PWD/next.bundle" journal/agent .env "$PWD/store.git")
    store_branch_bundle "$PWD/next.bundle" journal/agent "$PWD/store.git" "$returned"
    pack_branch_bundle "$PWD/store.git" "$returned" journal/agent "$PWD/back.bundle" .env
    accept_branch_bundle "$PWD/back.bundle" journal/agent owner .env
}

refuse_private() {
    new_project
    mkdir -p owner/example/.journal
    printf 'local\n' > owner/example/.journal/fixture
    commit_all owner private
    rm owner/example/.journal/fixture
    commit_all owner removed
    pack_branch_bundle owner '' journal/agent "$PWD/out.bundle" .env
}

move_snapshot() {
    local snapshot
    new_project
    printf 'staged\n' > owner/work.txt
    bundle_git -C owner add work.txt
    printf 'working\n' > owner/work.txt
    printf 'loose\n' > owner/loose.txt
    snapshot=$(pack_branch_snapshot "$PWD/owner" journal/snapshot "$PWD/snapshot.bundle" .env)
    unpack_branch_bundle "$PWD/snapshot.bundle" journal/snapshot machine .env
    restore_branch_snapshot machine "$snapshot"
}

private_files() {
    new_project
    printf '.env\n.other\n' > owner/.gitignore
    commit_all owner ignored
    printf 'chosen\n' > owner/.env
    printf 'omitted\n' > owner/.other
    pack_branch_bundle owner '' journal/agent "$PWD/out.bundle" .env
    unpack_branch_bundle "$PWD/out.bundle" journal/agent machine .env
    [ ! -e machine/.env ]
    pack_private_files owner .env "$PWD/extra.bundle"
    printf '.env\n' > paths
    install_private_files machine extra.bundle paths
    [ "$(cat machine/.env)" = chosen ]
    [ ! -e machine/.other ]
    ! pack_private_files owner work.txt "$PWD/tracked.bundle"
}

main() {
    . "$1/private-paths.sh"
    . "$1/lib/branch-bundle.sh"
    . "$1/lib/private-bundle.sh"

    case "$2" in
        round_trip) round_trip ;;
        incremental_round_trip) incremental_round_trip ;;
        move_snapshot) move_snapshot ;;
        refuse_private) refuse_private ;;
        private_files) private_files ;;
        *) return 1 ;;
    esac
}

main "$@"
