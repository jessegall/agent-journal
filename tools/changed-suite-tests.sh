#!/bin/sh
# Runs the test suites the changed files belong to: each changed domain's own suite, the Engine suite for the engine and
# the shared test support, and the App suite for the rest of the app. Extra arguments go to php artisan test.
set -u

main() {
    local root files suites
    root=$(cd "$(dirname "$0")/.." && pwd)
    files=$(list_changed_files "$root") || exit 2
    suites=$(suites_of "$root" "$files")
    if [ -z "$suites" ]; then
        echo "No test suite reaches the changed files."
        exit 0
    fi
    echo "Running the suites $suites."
    sh "$root/tools/container-run.sh" queue -- php artisan test "--testsuite=$suites" "$@"
}

# The files git sees changed against HEAD, and the new files it does not ignore.
list_changed_files() {
    local root=$1 changed untracked
    changed=$(git -C "$root" diff --name-only HEAD) || return 1
    untracked=$(git -C "$root" ls-files --others --exclude-standard) || return 1
    printf '%s\n%s\n' "$changed" "$untracked"
}

# The suite names the files belong to, joined by commas, each once and only when phpunit.xml declares it.
suites_of() {
    local root=$1 files=$2 file suite names=''
    for file in $files; do
        suite=$(suite_of "$file")
        if [ -n "$suite" ] && grep -q "<testsuite name=\"$suite\">" "$root/phpunit.xml"; then
            case ",$names," in
                *",$suite,"*) ;;
                *) names="${names:+$names,}$suite" ;;
            esac
        fi
    done
    printf '%s' "$names"
}

# The suite one file belongs to, or nothing for a file no suite tests.
suite_of() {
    case $1 in
        domain/Core/*) echo "$1" | cut -d/ -f3 ;;
        domain/*) echo "$1" | cut -d/ -f2 ;;
        app/Engine/* | tests/Engine/* | tests/Support/* | tests/TestCase.php | phpunit.xml) echo Engine ;;
        app/* | tests/Http/* | tests/Mcp/* | tests/Drivers/* | tests/Install/* | routes/* | lang/*) echo App ;;
    esac
}

main "$@"
