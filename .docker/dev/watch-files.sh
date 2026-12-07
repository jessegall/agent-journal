# A burst of edits counts once. The callbacks compare and replace a stamp for the files being watched.
wait_for_quiet() {
    local changed record quiet
    changed=$1
    record=$2
    quiet=$3
    "$record" "$quiet"
    sleep "${QUIET_SECONDS:-10}"

    while "$changed" "$quiet"; do
        "$record" "$quiet"
        sleep "${QUIET_SECONDS:-10}"
    done

}
