#!/bin/sh
# Checks the PHP types with four processes, printing how far it is and each find on a line of its own.

write_settings() {
    printf 'includes:\n    - /app/phpstan.neon\nparameters:\n    parallel:\n        maximumNumberOfProcesses: 4\n' > "$1"
}

run_phpstan() {
    vendor/bin/phpstan analyse -c "$1" --memory-limit=3G --error-format=raw 2>&1
}

main() {
    settings=/tmp/phpstan-four.neon
    write_settings "$settings"
    run_phpstan "$settings" | tr '\r' '\n' | grep --line-buffered -v '^Note' | sed -u 's|/app/||'
    echo phpstan-done
}

main "$@"
