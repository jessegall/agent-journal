#!/bin/sh
# The steps of a change of an extension that a journal in a cluster takes in its own way. Sourced by update.sh, beside
# extension-change.sh and cluster-update.sh, and run with the cluster's settings, which are namespace, registry and context.

# Runs the change with the tools of the cluster. A registry holds the images for others too, and an extension can be
# private, so there is none for a cluster that takes its images from one: run_cluster_extension_change <folder> <work> <lock> <installed>
run_cluster_extension_change() {
    local INSTALL_WORK=$2
    [ -z "${JOURNAL_IMAGE_REGISTRY:-}" ] || refuse_change "$2" unsupported update.extension_unsupported
    prepare_cluster_access "$1" "$2"
    put_back_failed_release "$namespace" "$2/candidate" || :
    run_change "$@"
}

# Clears the images no pod uses off a full disk, and fails when a build would still go below what a step leaves free.
make_cluster_change_space() {
    local free
    ! needs_k3s_rights "$context" || clear_unused_k3s_images "$registry" "$(cat "$1/target")"
    free=$(read_step_room)
    [ -z "$free" ] || [ "$free" -ge "$(($(read_step_space_needed) + BUILD_SPACE_NEEDED))" ]
}

# Builds the app's image with the extensions of this folder under a tag of its own and gives it to the cluster. The one
# that runs keeps its name, and is noted as the image of before.
build_cluster_extension() {
    local work=$1 commit image running key status
    check_stop "$work"
    commit=$(cat "$work/target")
    image=$registry/app:$(print_app_tag . "$commit")
    running=$(read_running_app_image) || fail_change "$work" build update.extension_build
    printf 'app %s\n' "$image" > "$work/images"
    printf '%s %s\n' "$image" "$running" > "$work/image-ids"
    print_text update.building
    key=$(read_github_key) || key=
    {
        status=0
        run_stoppable build_cluster_app_image "$(pwd)" "$registry" "$commit" "$context" "$key" 2>&1 < /dev/null ||
            status=$?
        echo "$status" > "$work/build.status"
    } | clean_output
    [ "$(cat "$work/build.status" 2> /dev/null)" = 0 ] || fail_after_stop "$work" build update.extension_build
    run_in_disk_room "$context" deliver_cluster_images "$context" "$image" ||
        fail_change "$work" build install.cluster_images_unloaded
}

# The image of the app that answers now; fails when there is none.
read_running_app_image() {
    kubectl --request-timeout=15s -n "$namespace" get deployment app \
        -o 'jsonpath={.spec.template.spec.containers[?(@.name=="app")].image}' | grep .
}

# The new app starts beside the old one and takes over once it answers, by the steps of an update. The tables are there
# already, so the job for them finds nothing to do, and the job before it gives the journal its rights on them.
switch_cluster_over() {
    local work=$1 installed=$2 values
    check_stop "$work"
    keep_plugin_releases . || fail_change "$work" start update.releases_not_kept
    values=$(prepare_cluster_values . "$namespace" "$registry" "$installed" "$address") ||
        fail_change "$work" start update.cluster_not_started
    keep_cluster_service_images . "$namespace" "$values" "$work/service-images"
    print_extensions_mark > "$work/change/to"
    note_change reason start
    start_cluster_candidate . "$namespace" "$values" "$work" ||
        fail_change "$work" start update.cluster_not_started
    write_installed_commit "$installed" || fail_change "$work" start update.cluster_not_started
    switch_cluster_release "$work" "$(print_app_tag . "$installed")"
}

# Gives the cluster the release of before again, when the new one was started, and sees that the journal answers.
put_back_cluster_change() {
    if [ -s "$1/cluster-old-revision" ]; then
        rollback_cluster_candidate "$namespace" "$1" || return 1
        rm -f "$1/cluster-old-revision"
    fi
}

# Whether the pods that answer a user all run.
cluster_answers() {
    wait_for_release_pods "$namespace" && run_limited "$APP_ANSWER_SECONDS" run_in_app true > /dev/null
}

# Sees that the image of before runs again and takes away the one the change built.
drop_cluster_change_image() {
    [ -s "$1/images" ] || return 0
    [ "$(read_running_app_image)" = "$(print_previous_app_image "$1")" ] || return 1
    drop_unused_image "$(print_app_image "$1")"
}

# Takes an image away unless a service still runs on it, or the cluster does not say so.
drop_unused_image() {
    local used
    used=$(kubectl --request-timeout=15s -n "$namespace" get deployments,statefulsets -o json |
        HOME=/dev/null jq -r '.. | .image? // empty') || return 0
    [ -n "$used" ] || return 0
    printf '%s\n' "$used" | grep -qxF -- "$1" || remove_cluster_image "$1" "$context"
}

# Looks at the memory of the new pods, and takes away the image they replaced.
finish_cluster_change() {
    local image
    check_cluster_service_memory "$1" "$namespace" || :
    image=$(print_previous_app_image "$1")
    [ -z "$image" ] || drop_unused_image "$image"
}

# Deletes the data of an extension that is out, in a pod with the sign-in of the migrations: in a cluster the journal
# itself may drop no table. It sends the open pages nothing, which the updater does: delete_cluster_extension_data <work> <extension>
delete_cluster_extension_data() {
    local work=$1 id=$2 values image answer
    values=$work/values.json
    [ -s "$values" ] || values=$(prepare_cluster_values . "$namespace" "$registry" "$(cat "$work/target")" "$address") ||
        return 1
    image=$(read_running_app_image) || return 1
    answer=$(run_as_migrator "$namespace" journal-extension-data "$image" "$values" 600 \
        "BROADCAST_CONNECTION=log php artisan journal:delete-extension-data $id 2>&1 && echo deleted || echo kept") || return 1
    printf '%s\n' "$answer" | clean_output
    printf '%s\n' "$answer" | grep -qx deleted
}

# Puts right a change that was cut off, with the tools of the cluster: recover_cluster_change <work>
recover_cluster_change() {
    local INSTALL_WORK=$1
    prepare_cluster_access . "$1"
    recover_extension_change "$1"
}

# The users a dump of a cluster names besides those of the copy: the journal there has one that only reads and writes rows.
add_cluster_users() {
    ask_copy "CREATE ROLE \"$(read_database_name)\" NOLOGIN" \
        "GRANT artifact_viewer_owner TO \"$(read_database_owner)\"" \
        "GRANT guest_chat_owner TO \"$(read_database_owner)\""
}

# Holds new requests and work, as an update of the journal does. The workers of the runtime pod take no job meanwhile.
hold_cluster_work() {
    touch "$1/held"
    run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan down > /dev/null
}

# Lets nobody write in the tables the update replaces, once every change that runs in them has ended. A request that
# began before the hold then fails instead of writing what the new tables would not have: close_running_tables <work>
close_running_tables() {
    local names role
    names=$(list_kept_tables "$1") || return 1
    printf '%s' "$names" > "$1/change/closing" || return 1
    [ -s "$1/change/closing" ] || return 0
    printf '\n' >> "$1/change/closing"
    names=$(print_qualified "$1/change/closing")
    role=$(read_database_name)
    {
        printf "SET LOCAL lock_timeout = '60s';\n"
        printf 'LOCK TABLE %s IN ACCESS EXCLUSIVE MODE;\n' "$names"
        printf 'REVOKE INSERT, UPDATE, DELETE, TRUNCATE ON %s FROM "%s";\n' "$names" "$role"
    } | run_on_journal
}

# Gives the journal its rights on its tables again and lets requests and work in.
release_cluster_work() {
    printf 'GRANT SELECT, INSERT, UPDATE, DELETE, TRUNCATE ON ALL TABLES IN SCHEMA public TO "%s";\n' \
        "$(read_database_name)" | run_on_journal || return 1
    run_limited "$APP_ANSWER_SECONDS" run_in_app php artisan up > /dev/null || return 1
    rm -f "$1/held"
}
