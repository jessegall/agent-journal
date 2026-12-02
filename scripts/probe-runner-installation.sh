#!/bin/sh
# Qualifies the part controller on a real agent daemon, run on the daemon's own host with its docker command and root:
#   sh scripts/probe-runner-installation.sh [agent image]   prints one evidence line per check, exits 1 on any failure
set -eu

STATE=/run/journal-part
CONTROL=/opt/journal/control

main() {
    local image results daemon digest point volume container cgroup
    image=${1:-journal-agent-claude:latest}
    results=$(mktemp -d)
    daemon=$(describe_daemon)
    digest=$(read_image_digest "$image")
    point=$(make_propagation_point)
    volume=$(docker volume create "journal-part-probe-$(new_key)")
    container=$(start_agent "$image" "$point" "$volume")
    trap "leave_nothing $container $point $volume ''" EXIT
    cgroup=$(delegate_control "$container" "$point")
    trap "leave_nothing $container $point $volume $cgroup" EXIT
    record "$results" daemon pass "$daemon"
    record "$results" image pass "$image $digest"
    record "$results" mount pass "control $cgroup/control through $point, state volume $volume"
    check_delegation "$results" "$container"
    check_immutable_program "$results" "$container"
    check_private_state "$results" "$container"
    check_start "$results" "$container"
    check_privileges "$results" "$container"
    check_nested_folder "$results" "$container"
    check_refused_folder "$results" "$container"
    check_refused_redirect "$results" "$container"
    check_parent_exit "$results" "$container"
    check_disconnect "$results" "$container"
    check_changed_scope "$results" "$container"
    check_quarantined_slots "$results" "$container"
    retire_agent "$results" "$container" "$point" "$volume" "$cgroup"
    trap - EXIT
    print_result "$results"
}

# A probe that stops early still removes its container, mounts, volume and cgroup folders.
leave_nothing() {
    docker rm -f "$1" > /dev/null 2>&1 || true
    umount "$2" 2> /dev/null || true
    umount "$2" 2> /dev/null || true
    rmdir "$2" 2> /dev/null || true
    docker volume rm "$3" > /dev/null 2>&1 || true
    [ -z "$4" ] || find "/sys/fs/cgroup$4" -depth -type d -exec rmdir {} \; 2> /dev/null || true
}

# One evidence line, and a failure kept so the probe's end can say whether every check passed.
record() {
    local results="$1"
    printf 'evidence %s %s: %s\n' "$2" "$3" "$4"
    [ "$3" != "fail" ] || touch "$results/failed"
}

describe_daemon() {
    docker info --format 'docker {{.ServerVersion}}, cgroup v{{.CgroupVersion}} {{.CgroupDriver}}, {{.OperatingSystem}}'
}

read_image_digest() {
    docker image inspect --format '{{.Id}}' "$1"
}

new_key() {
    head -c 600 /dev/urandom | tr -dc '0-9a-z' | head -c 26
}

# A shared mount point on the daemon's host: what is mounted on it later appears inside the agent container.
make_propagation_point() {
    local point
    point="/run/journal-control/probe-$(new_key)"
    mkdir -p "$point"
    mount --bind "$point" "$point"
    mount --make-shared "$point"
    printf '%s\n' "$point"
}

start_agent() {
    docker run -d --cgroupns=private --user 10001 \
        --mount "type=bind,src=$2,dst=$CONTROL,bind-propagation=rslave" \
        --mount "type=volume,src=$3,dst=$STATE" \
        --entrypoint sleep "$1" 3600
}

# The control folder is made under the container's own cgroup, root-owned and closed to the agent, then handed in.
delegate_control() {
    local container="$1"
    local point="$2"
    local cgroup
    cgroup=$(sed -n 's/^0:://p' "/proc/$(docker inspect -f '{{.State.Pid}}' "$container")/cgroup")
    mkdir -m 0755 "/sys/fs/cgroup$cgroup/control"
    mount --bind "/sys/fs/cgroup$cgroup/control" "$point"
    docker exec -u 0 "$container" chmod 0700 "$STATE"
    printf '%s\n' "$cgroup"
}

as_root() {
    docker exec -u 0 "$1" sh -c "$2"
}

as_agent() {
    docker exec -u 10001 "$1" sh -c "$2"
}

check_delegation() {
    local results="$1"
    local container="$2"
    local refused=0
    as_root "$container" "mkdir $CONTROL/probe-scope && rmdir $CONTROL/probe-scope" || { record "$results" delegation fail "root cannot make a scope"; return; }
    as_root "$container" "mkdir $CONTROL/probe-scope"
    as_agent "$container" "mkdir $CONTROL/agent-scope" 2> /dev/null || refused=$((refused + 1))
    as_agent "$container" "echo 1 > $CONTROL/probe-scope/cgroup.procs" 2> /dev/null || refused=$((refused + 1))
    as_agent "$container" "echo 1 > $CONTROL/probe-scope/cgroup.kill" 2> /dev/null || refused=$((refused + 1))
    as_root "$container" "rmdir $CONTROL/probe-scope"
    if [ "$refused" -eq 3 ]; then
        record "$results" delegation pass "root makes and removes scopes; the agent is refused a scope, a move and a kill"
    else
        record "$results" delegation fail "the agent passed $((3 - refused)) of the control writes"
    fi
}

check_immutable_program() {
    local results="$1"
    local container="$2"
    local owners
    owners=$(as_root "$container" "stat -c '%u %a' /opt/journal /opt/journal/journal-part /opt/journal/journal-part-child")
    if [ "$owners" = "$(printf '0 755\n0 755\n0 755')" ] && ! as_agent "$container" "touch /opt/journal/journal-part" 2> /dev/null; then
        record "$results" program pass "root-owned 0755 and refused to the agent"
    else
        record "$results" program fail "owners and modes: $owners"
    fi
}

check_private_state() {
    local results="$1"
    local container="$2"
    if as_agent "$container" "ls $STATE" > /dev/null 2>&1 || as_agent "$container" "touch $STATE/probe" 2> /dev/null; then
        record "$results" state fail "the agent reads or writes the private state"
    else
        record "$results" state pass "the agent can neither read nor write the private state"
    fi
}

# Writes a part's spec as the journal would: each value its own file, ending in the marker dot.
write_spec() {
    local container="$1"
    local key="$2"
    local folder="$3"
    local output="$4"
    local number=1000 argument
    shift 4
    as_root "$container" "mkdir -p $STATE/specs/$key/arguments"
    printf '%s.' "$folder" | docker exec -i -u 0 "$container" sh -c "cat > $STATE/specs/$key/folder"
    printf '%s.' "$output" | docker exec -i -u 0 "$container" sh -c "cat > $STATE/specs/$key/output"
    for argument in "$@"; do
        number=$((number + 1))
        printf '%s.' "$argument" | docker exec -i -u 0 "$container" sh -c "cat > $STATE/specs/$key/arguments/$number"
    done
}

# Runs a part to its end; its output lands in the results folder, the controller's own status is printed and the
# part's own status is in its manifest.
run_part() {
    local results="$1"
    local container="$2"
    local key="$3"
    local status=0
    docker exec -u 0 "$container" /opt/journal/journal-part start "$key" > "$results/$key.out" 2> "$results/$key.err" || status=$?
    printf '%s\n' "$status"
}

read_manifest_value() {
    as_root "$1" "sed -n 's/^$3 //p' $STATE/manifests/$2"
}

part_record() {
    as_root "$1" "cat $STATE/records/$2"
}

check_start() {
    local results="$1"
    local container="$2"
    local key status
    key=$(new_key)
    write_spec "$container" "$key" /home/agent '' printf 'a\nb'
    status=$(run_part "$results" "$container" "$key")
    if [ "$status" = 0 ] && [ "$(cat "$results/$key.out")" = "$(printf 'a\nb')" ] \
        && [ "$(read_manifest_value "$container" "$key" stdout-bytes)" = 3 ] \
        && [ "$(read_manifest_value "$container" "$key" stdout-sha256)" = "$(sha256sum < "$results/$key.out" | cut -d ' ' -f 1)" ] \
        && [ "$(read_manifest_value "$container" "$key" cleanup)" = clean ] && [ "$(part_record "$container" "$key")" = removed ]; then
        record "$results" start pass "exact bytes, digest and count in the manifest, an empty scope removed"
    else
        record "$results" start fail "status $status, record $(part_record "$container" "$key")"
    fi
}

check_privileges() {
    local results="$1"
    local container="$2"
    local key status lines
    key=$(new_key)
    write_spec "$container" "$key" /home/agent '' sh -c 'grep -E "^(Uid|Gid|Groups|Cap[A-Za-z]+|NoNewPrivs):" /proc/$$/status; ls /proc/$$/fd'
    status=$(run_part "$results" "$container" "$key")
    lines=$(tr '\t' ' ' < "$results/$key.out" | tr -s ' ')
    if [ "$status" = 0 ] && printf '%s\n' "$lines" | grep -qx 'Uid: 10001 10001 10001 10001' \
        && printf '%s\n' "$lines" | grep -qx 'Gid: 10001 10001 10001 10001' \
        && printf '%s\n' "$lines" | grep -qx 'Groups: *' && printf '%s\n' "$lines" | grep -qx 'NoNewPrivs: 1' \
        && [ "$(printf '%s\n' "$lines" | grep -c '^Cap[A-Za-z]*: 0000000000000000$')" = 5 ] \
        && ! printf '%s\n' "$lines" | grep -qx 9; then
        record "$results" privileges pass "uid and gid 10001 everywhere, no groups, no capabilities, no new privileges, fd 9 closed"
    else
        record "$results" privileges fail "$(printf '%s' "$lines" | tr '\n' ';')"
    fi
}

check_nested_folder() {
    local results="$1"
    local container="$2"
    local key status
    key=$(new_key)
    as_agent "$container" "mkdir -p /home/agent/probe/nested"
    write_spec "$container" "$key" /home/agent/probe/nested '' pwd
    status=$(run_part "$results" "$container" "$key")
    if [ "$status" = 0 ] && [ "$(cat "$results/$key.out")" = /home/agent/probe/nested ]; then
        record "$results" folder pass "a nested working folder is entered as the agent"
    else
        record "$results" folder fail "status $status"
    fi
}

check_refused_folder() {
    local results="$1"
    local container="$2"
    local key status
    key=$(new_key)
    write_spec "$container" "$key" /root '' pwd
    run_part "$results" "$container" "$key" > /dev/null
    status=$(read_manifest_value "$container" "$key" status)
    if [ "$status" = 126 ] && [ ! -s "$results/$key.out" ]; then
        record "$results" folder-refused pass "a folder the agent cannot enter ends 126 before the program"
    else
        record "$results" folder-refused fail "status $status"
    fi
}

check_refused_redirect() {
    local results="$1"
    local container="$2"
    local key status
    key=$(new_key)
    write_spec "$container" "$key" /home/agent /etc/journal-probe printf written
    run_part "$results" "$container" "$key" > /dev/null
    status=$(read_manifest_value "$container" "$key" status)
    if [ "$status" != 0 ] && ! as_root "$container" "test -e /etc/journal-probe"; then
        record "$results" redirect-refused pass "an output file the agent cannot write ends $status and is never made"
    else
        record "$results" redirect-refused fail "status $status"
    fi
}

check_parent_exit() {
    local results="$1"
    local container="$2"
    local key status started ended
    key=$(new_key)
    write_spec "$container" "$key" /home/agent '' sh -c 'sleep 60 & echo started'
    started=$(date +%s)
    status=$(run_part "$results" "$container" "$key")
    ended=$(date +%s)
    if [ "$status" = 0 ] && [ "$(read_manifest_value "$container" "$key" cleanup)" = killed ] \
        && [ $((ended - started)) -ge 5 ] && [ "$(part_record "$container" "$key")" = removed ]; then
        record "$results" parent-exit pass "a descendant left by the first process is killed after the grace, in $((ended - started)) seconds"
    else
        record "$results" parent-exit fail "status $status, cleanup $(read_manifest_value "$container" "$key" cleanup)"
    fi
}

# The journal's connection going away leaves the part running to its own end with its manifest.
check_disconnect() {
    local results="$1"
    local container="$2"
    local key client
    key=$(new_key)
    write_spec "$container" "$key" /home/agent '' sleep 3
    docker exec -u 0 "$container" /opt/journal/journal-part start "$key" > /dev/null 2>&1 &
    client=$!
    sleep 1
    kill "$client" 2> /dev/null || true
    sleep 5
    if [ "$(read_manifest_value "$container" "$key" status)" = 0 ] && [ "$(part_record "$container" "$key")" = removed ]; then
        record "$results" disconnect pass "the part ran to its end after the client left, with its manifest and an empty scope"
    else
        record "$results" disconnect fail "record $(part_record "$container" "$key")"
    fi
}

# Starts a part that outlives its controller: the controller is killed and its scope keeps the sleeper.
strand_part() {
    local container="$1"
    local key="$2"
    write_spec "$container" "$key" /home/agent '' sleep 300
    docker exec -u 0 "$container" /opt/journal/journal-part start "$key" > /dev/null 2>&1 &
    sleep 2
    as_root "$container" "for file in /proc/[0-9]*/cmdline; do tr '\\000' ' ' < \$file | grep -q '^/bin/sh /opt/journal/journal-part start $key' && kill -9 \$(basename \$(dirname \$file)); done; true"
    sleep 1
}

check_changed_scope() {
    local results="$1"
    local container="$2"
    local key status=0
    key=$(new_key)
    strand_part "$container" "$key"
    as_root "$container" "echo 1 > $CONTROL/part-$key/cgroup.kill; sleep 1; rmdir $CONTROL/part-$key; mkdir $CONTROL/part-$key"
    docker exec -u 0 "$container" /opt/journal/journal-part cleanup "$key" 2> /dev/null || status=$?
    if [ "$status" = 3 ] && part_record "$container" "$key" | grep -q '^quarantined '; then
        record "$results" changed-scope pass "a scope replaced under its name is refused and quarantined until its container goes"
    else
        record "$results" changed-scope fail "cleanup ended $status"
    fi
}

check_quarantined_slots() {
    local results="$1"
    local container="$2"
    local keys="" key cleaned=0 slot
    for slot in 1 2 3 4; do
        key=$(new_key)
        strand_part "$container" "$key"
        keys="$keys $key"
    done
    for key in $keys; do
        if as_root "$container" "grep -qx 'populated 1' $CONTROL/part-$key/cgroup.events" \
            && docker exec -u 0 "$container" /opt/journal/journal-part cleanup "$key" \
            && [ "$(part_record "$container" "$key")" = removed ] && ! as_root "$container" "test -d $CONTROL/part-$key"; then
            cleaned=$((cleaned + 1))
        fi
    done
    if [ "$cleaned" = 4 ]; then
        record "$results" slot-recovery pass "four parts whose controllers died were each proved, emptied and removed"
    else
        record "$results" slot-recovery fail "$cleaned of four recovered"
    fi
}

# The exact container is removed; what Docker leaves of its cgroup is removed here, and the result is evidence.
retire_agent() {
    local results="$1"
    local container="$2"
    local point="$3"
    local volume="$4"
    local cgroup="$5"
    local left
    docker rm -f "$container" > /dev/null
    umount "$point"
    umount "$point"
    rmdir "$point"
    left=$(find "/sys/fs/cgroup$cgroup" -depth -type d 2> /dev/null | wc -l)
    find "/sys/fs/cgroup$cgroup" -depth -type d -exec rmdir {} \; 2> /dev/null || true
    docker volume rm "$volume" > /dev/null
    if [ ! -d "/sys/fs/cgroup$cgroup" ]; then
        record "$results" retirement pass "the container's cgroup is gone; $left folders were left by Docker and removed"
    else
        record "$results" retirement fail "the container's cgroup stays at $cgroup"
    fi
}

print_result() {
    local results="$1"
    if [ -e "$results/failed" ]; then
        rm -rf "$results"
        echo "The part controller is not qualified on this daemon."
        return 1
    fi
    rm -rf "$results"
    echo "The part controller is qualified on this daemon."
}

main "$@"
