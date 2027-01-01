#!/bin/sh
# What an installation gives the viewer of shared artifacts and the program for the guests of chats, which comes in the
# same image: a password of its own each, its login in the database and its settings. Sourced after settings.sh and random.sh.

VIEWER_PASSWORD_FILE=storage/installation/artifact-viewer-password
GUEST_PASSWORD_FILE=storage/installation/guest-chat-password
# The journal reads here that the viewer is still being built.
VIEWER_BUILDING_FILE=storage/installation/reports/building-artifact-viewer

# Writes what the viewer needs before its image is built and its service starts, in the installation's folder.
prepare_viewer() {
    write_viewer_password && switch_viewer_service_on && write_viewer_build && rm -f -- "$VIEWER_BUILDING_FILE"
}

# The same without switching the viewer on, so Compose builds and starts the journal without it.
prepare_viewer_files() {
    write_viewer_password && write_viewer_build && mark_viewer_building
}

# Records when the viewer was last reported on its way, which the journal believes for a while.
mark_viewer_building() {
    mkdir -p "$(dirname "$VIEWER_BUILDING_FILE")" && date +%s > "$VIEWER_BUILDING_FILE"
}

# The passwords of both programs. Each runs as a user of its own, which reads its file.
write_viewer_password() {
    write_password "$VIEWER_PASSWORD_FILE" && write_password "$GUEST_PASSWORD_FILE"
}

# A password made once, from nothing the journal holds: write_password <file>
write_password() {
    [ ! -s "$1" ] || return 0
    mkdir -p "$(dirname "$1")" &&
        random_hex 32 > "$1.new" &&
        chmod 0444 "$1.new" &&
        mv -f "$1.new" "$1"
}

# Has Compose build and start the viewer with the other services.
switch_viewer_service_on() {
    local profiles
    profiles=$(read_setting COMPOSE_PROFILES)
    case ",$profiles," in
        *,artifact-sharing,*) return 0 ;;
    esac
    set_setting COMPOSE_PROFILES "${profiles:+$profiles,}artifact-sharing"
}

# The app leases links to the viewer of this number alone, so a viewer of another release shows nothing.
write_viewer_build() {
    [ -d "${1:-.}/rust/artifact-viewer" ] || return 0
    set_setting JOURNAL_ARTIFACT_VIEWER_BUILD "$(print_viewer_build "${1:-.}")"
}

# One number for what the viewer is built from, which a commit that changes none of it leaves as it is.
print_viewer_build() {
    [ -d "$1/rust/artifact-viewer" ] || { echo none && return; }
    (cd "$1" && cat rust/artifact-viewer/Cargo.toml rust/artifact-viewer/src/*.rs rust/Cargo.lock \
        .docker/hooks/Dockerfile && { [ ! -d rust/artifact-viewer/src/guest ] || cat rust/artifact-viewer/src/guest/*.rs; }) |
        cksum | tr ' ' '-'
}

# Gives both programs their logins in the database that runs, before a migration grants them their reads. The passwords
# go in as input, so no list of processes shows them.
prepare_viewer_login() {
    local user password guest
    password=$(cat "$VIEWER_PASSWORD_FILE") || return 1
    guest=$(cat "$GUEST_PASSWORD_FILE") || return 1
    user=$(read_setting DB_USERNAME)
    { print_viewer_login "$password" && print_guest_login "$guest"; } | docker compose exec -T postgres \
        psql -q -X -v ON_ERROR_STOP=1 -U "${user:-journal}" -d postgres > /dev/null
}

# The statements that make the viewer's two users where they are missing: the one that logs in, and the one that owns
# the read it may call.
print_viewer_login() {
    cat << SQL
DO \$\$ BEGIN CREATE ROLE artifact_viewer_owner NOLOGIN; EXCEPTION WHEN duplicate_object OR unique_violation THEN NULL; END \$\$;
DO \$\$ BEGIN CREATE ROLE artifact_viewer; EXCEPTION WHEN duplicate_object OR unique_violation THEN NULL; END \$\$;
ALTER ROLE artifact_viewer LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION CONNECTION LIMIT 4 PASSWORD '$1';
SQL
}

# The statements that make the guest program's two users where they are missing, as for the viewer.
print_guest_login() {
    cat << SQL
DO \$\$ BEGIN CREATE ROLE guest_chat_owner NOLOGIN; EXCEPTION WHEN duplicate_object OR unique_violation THEN NULL; END \$\$;
DO \$\$ BEGIN CREATE ROLE guest_chat; EXCEPTION WHEN duplicate_object OR unique_violation THEN NULL; END \$\$;
ALTER ROLE guest_chat LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION CONNECTION LIMIT 8 PASSWORD '$1';
SQL
}

# The journal's sign-in cookie must reach its own address alone, as a link may be opened under the same parent domain.
has_host_only_session() {
    case $(read_setting SESSION_DOMAIN) in
        ''|null|'""') return 0 ;;
        *) return 1 ;;
    esac
}
