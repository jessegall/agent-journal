#!/bin/sh
# What an installation gives the viewer of shared artifacts: a password of its own, its login in the database and its
# settings. Sourced after settings.sh and random.sh.

VIEWER_PASSWORD_FILE=storage/installation/artifact-viewer-password

# Writes what the viewer needs before its image is built and its service starts, in the installation's folder.
prepare_viewer() {
    write_viewer_password && switch_viewer_service_on && write_viewer_build
}

# A password made once, from nothing the journal holds. The viewer runs as a user of its own, which reads the file.
write_viewer_password() {
    [ ! -s "$VIEWER_PASSWORD_FILE" ] || return 0
    mkdir -p "$(dirname "$VIEWER_PASSWORD_FILE")" &&
        random_hex 32 > "$VIEWER_PASSWORD_FILE.new" &&
        chmod 0444 "$VIEWER_PASSWORD_FILE.new" &&
        mv -f "$VIEWER_PASSWORD_FILE.new" "$VIEWER_PASSWORD_FILE"
}

# Has Compose build and start the viewer with the other services. The front door passes nothing on to it for that.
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
        .docker/hooks/Dockerfile) | cksum | tr ' ' '-'
}

# Gives the viewer its login in the database that runs, before a migration grants it its one read. The password goes in
# as input, so no list of processes shows it.
prepare_viewer_login() {
    local user password
    password=$(cat "$VIEWER_PASSWORD_FILE") || return 1
    user=$(read_setting DB_USERNAME)
    print_viewer_login "$password" | docker compose exec -T postgres \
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

# The journal's sign-in cookie must reach its own address alone, as a link may be opened under the same parent domain.
has_host_only_session() {
    case $(read_setting SESSION_DOMAIN) in
        ''|null|'""') return 0 ;;
        *) return 1 ;;
    esac
}
