#!/bin/sh
# Checks the PHP types with one process, printing how far it is and each find on a line of its own, and exits with
# PHPStan's own status, so a find or a failure to start stops the chain it runs in.

write_settings() {
    printf 'includes:\n    - /app/phpstan.neon\nparameters:\n    parallel:\n        maximumNumberOfProcesses: 1\n' > "$1"
}

# Runs PHPStan and writes its exit status to the file, as a pipe would hide it.
run_phpstan() {
    vendor/bin/phpstan analyse -c "$1" --memory-limit=3G --error-format=raw 2>&1
    echo "$?" > "$2"
}

show_lines() {
    tr '\r' '\n' | grep --line-buffered -v '^Note' | sed -u 's|/app/||'
}

main() {
    settings=/tmp/phpstan-progress.neon
    status_file=/tmp/phpstan-progress.status
    write_settings "$settings"
    run_phpstan "$settings" "$status_file" | show_lines
    status=$(cat "$status_file")
    echo phpstan-done
    exit "$status"
}

main "$@"
