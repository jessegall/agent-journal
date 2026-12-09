#!/bin/sh
# Verifies isolated credentials or prepares a separate credential generation.

reconcile_credentials() {
    if [ "$layout" = existing ] && [ -f "$base/accounts-volume" ]; then
        migrate_credentials
        return
    fi
    store_recovery_key
    verify_existing_credentials
}

verify_credential_recovery() {
    if [ -f "$recovery/credential-generation" ]; then
        verify_migration_generation
        return
    fi
    verify_recovery_key
}

read_credential_image() {
    local image
    image=$(read_setting "$base/credential-image")
    case "$image" in
        sha256:*) verify_container_id "${image#sha256:}" || return 1 ;;
        *) return 1 ;;
    esac
    [ "$(call_engine image inspect --format '{{.Id}}' "$image")" = "$image" ] ||
        refuse 'The reviewed credential image is unavailable.'
    printf '%s\n' "$image"
}

read_credential_references() {
    read_database "SELECT json_build_array(id, actor_type, actor_id, provider, credential_ref, remote_id)
        FROM integration_accounts ORDER BY id"
}

verify_existing_credentials() {
    local credential_volume approved_image available manifest proof
    [ "$layout" = existing ] || return 0
    credential_volume=$(read_setting "$reservation/credential-store")
    available=$(call_engine volume ls --format '{{.Name}}') || return
    if ! verify_list_member "$credential_volume" "$available"; then
        private_write "$state/credential-verification" recovery-required
        return
    fi
    approved_image=$(read_credential_image)
    manifest=$recovery/references.jsonl
    read_credential_references > "$manifest" || return
    proof=$(verify_credential_volume "$credential_volume" "$recovery/credentials.env" "$approved_image" < "$manifest") ||
        refuse 'The sealed credentials did not match their owners and references.'
    private_write "$recovery/verified-credentials" "$proof"
}

verify_credential_volume() {
    local mount_source
    mount_source=$(printf 'source=%s/tools' "$base" | sed 's/"/""/g') || return
    call_engine run --rm -i --network none --read-only --cap-drop ALL \
        --security-opt no-new-privileges --entrypoint php --env-file "$2" \
        --mount "type=bind,\"$mount_source\",target=/supervisor,readonly" \
        --mount "type=volume,source=$1,target=/srv/journal/credentials,readonly" \
        "$3" /supervisor/verify-credentials.php /srv/journal/credentials
}

record_credential_volume() {
    local volume volume_identity
    volume=$(read_setting "$reservation/credential-store")
    volume_identity=$(read_credential_volume "$volume") || return
    match_credential_volume "$recovery/volume-identity" "$volume_identity"
}

read_credential_volume() {
    local volume=$1 available identity
    verify_service_name "$volume" || return
    available=$(call_engine volume ls --format '{{.Name}}') || return
    if ! verify_list_member "$volume" "$available"; then
        printf '%s\n' missing
        return
    fi
    identity=$(call_engine volume inspect --format '{{.Name}} {{.CreatedAt}} {{.Driver}}' "$volume") || return
    [ -n "$identity" ] || refuse 'The credential volume has no identity.'
    printf '%s\n' "$identity"
}

match_credential_volume() {
    local receipt=$1 volume_identity=$2
    if [ -e "$receipt" ]; then
        [ "$(read_setting "$receipt")" = "$volume_identity" ] || refuse 'The credential volume was replaced.'
        return
    fi
    private_write "$receipt" "$volume_identity"
    sync
}

migrate_credentials() {
    local migration=$recovery/migration old_accounts isolated target snapshot approved_image source receipts
    local manifest current prepared proof
    mkdir -p "$migration"
    require_private_folder "$migration"
    old_accounts=$(read_setting "$base/accounts-volume")
    isolated=$(read_setting "$reservation/credential-store")
    [ "$old_accounts" != "$isolated" ] || refuse 'The reviewed credential stores must be distinct.'
    source=$(read_credential_volume "$old_accounts") || return
    [ "$source" != missing ] || refuse 'The reviewed accounts volume is unavailable.'
    match_credential_volume "$migration/accounts-identity" "$source"
    source=$(read_credential_volume "$isolated") || return
    match_credential_volume "$migration/isolated-identity" "$source"
    approved_image=$(read_credential_image) || return
    target=journal-credentials-$instance_id
    snapshot=journal-credential-snapshot-$instance_id
    ensure_resource volume "$target"
    ensure_resource volume "$snapshot"
    receipts=$(read_credential_volume "$target") || return
    match_credential_volume "$migration/destination-identity" "$receipts"
    receipts=$(read_credential_volume "$snapshot") || return
    match_credential_volume "$migration/snapshot-identity" "$receipts"
    prepare_migration_keys "$migration"
    manifest=$migration/original.jsonl
    current=$migration/current.jsonl
    prepared=$migration/prepared.sql
    read_credential_references > "$current" || return
    if [ ! -e "$manifest" ]; then
        mv -f "$current" "$manifest" || return
        sync
    fi
    if [ ! -e "$prepared" ]; then
        prepare_credential_migration "$target" "$snapshot" "$old_accounts" "$isolated" "$approved_image" \
            < "$manifest" > "$prepared.pending" || refuse 'The reviewed stores did not match the saved credential references.'
        mv -f "$prepared.pending" "$prepared" || return
        sync
    fi
    require_private_file "$prepared"
    private_write "$recovery/credential-generation" "$target"
    sync
    runtime_compose exec -T postgres sh -ec '
        exec psql -X -q -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"
    ' < "$prepared" >/dev/null || refuse 'Credential references changed during adoption.'
    read_credential_references > "$current" || return
    proof=$(verify_credential_volume "$target" "$migration/credentials.env" "$approved_image" < "$current") ||
        refuse 'The new credential generation could not be verified.'
    private_write "$recovery/verified-credentials" "$proof"
    private_write "$state/credential-verification" migrated
}

prepare_migration_keys() {
    local migration=$1 bundle=$1/migration.env credentials=$1/credentials.env fingerprint
    if [ ! -e "$credentials" ]; then
        write_installation_key "$credentials" || return
        sync
    fi
    fingerprint=$(hash_private_file "$credentials") || return
    if [ -e "$migration/key-fingerprint" ]; then
        [ "$(read_setting "$migration/key-fingerprint")" = "$fingerprint" ] || refuse 'The migration key changed.'
    else
        private_write "$migration/key-fingerprint" "$fingerprint" || return
        sync
    fi
    if [ ! -e "$bundle" ]; then
        assemble_migration_keys "$migration" > "$bundle.pending" || return
        mv -f "$bundle.pending" "$bundle" || return
        sync
    fi
    require_private_file "$bundle"
}

assemble_migration_keys() {
    local migration=$1
    require_private_file "$migration/credentials.env"
    cat "$migration/credentials.env" || return
    copy_installation_key "$installation/.credentials.env" "$installation/.env" "$migration/original.env" || {
        [ ! -s "$migration/original.env" ] &&
            [ ! -e "$installation/.credentials.env" ] &&
            { [ ! -e "$installation/.env" ] || verify_settings_without_key "$installation/.env"; } || return 1
    }
    sed 's/^INTEGRATION_CREDENTIALS_KEY=/SOURCE_CREDENTIALS_KEY=/' "$migration/original.env" || return
    if [ -e "$installation/.env" ]; then
        require_private_file "$installation/.env"
        sed -n 's/^APP_KEY=base64:/SOURCE_APPLICATION_KEY=/p' "$installation/.env"
    fi
}

prepare_credential_migration() {
    local target=$1 snapshot=$2 old_accounts=$3 isolated=$4 image=$5 mount_source
    mount_source=$(printf 'source=%s/tools' "$base" | sed 's/"/""/g') || return
    set -- --mount "type=volume,source=$old_accounts,target=/accounts,readonly" \
        --mount "type=volume,source=$target,target=/srv/journal/credentials" \
        --mount "type=volume,source=$snapshot,target=/snapshot"
    if [ "$(read_setting "$migration/isolated-identity")" != missing ]; then
        set -- "$@" --mount "type=volume,source=$isolated,target=/isolated,readonly"
    fi
    call_engine run --rm -i --network none --read-only --cap-drop ALL --cap-add DAC_OVERRIDE --cap-add CHOWN \
        --security-opt no-new-privileges --user 0:0 --entrypoint php --env-file "$migration/migration.env" \
        --mount "type=bind,\"$mount_source\",target=/supervisor,readonly" "$@" \
        "$image" /supervisor/reseal-credentials.php /accounts/.integrations /isolated /srv/journal/credentials /snapshot 10020
}

verify_migration_generation() {
    local migration=$recovery/migration target identity fingerprint
    target=$(read_setting "$recovery/credential-generation")
    [ "$target" = "journal-credentials-$instance_id" ] || refuse 'The credential generation changed.'
    identity=$(read_credential_volume "$target") || return
    [ "$identity" = "$(read_setting "$migration/destination-identity")" ] || refuse 'The credential generation volume changed.'
    require_private_file "$migration/credentials.env"
    fingerprint=$(hash_private_file "$migration/credentials.env") || return
    [ "$fingerprint" = "$(read_setting "$migration/key-fingerprint")" ] || refuse 'The migration key changed.'
    read_setting "$recovery/verified-credentials" >/dev/null
}
