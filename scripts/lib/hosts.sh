#!/bin/sh
# Shared by the scripts that enroll a host: whether the journal's database still knows it.
#   . scripts/lib/hosts.sh   (with scripts/lib/templates.sh)

# Succeeds while the database knows the host and fails once it does not; any other answer stops the script, as
# forgetting a host on an error would destroy its state.
is_host_known() {
    local answer
    answer=$(docker compose exec -T app php -d memory_limit=512M artisan tinker --execute \
        "$(fill_template scripts/lib/host-known.php host="$1")")
    case "$answer" in
        *known*) return 0 ;;
        *gone*) return 1 ;;
        *) echo "Could not tell whether the database knows host $1: $answer" >&2; exit 1 ;;
    esac
}
