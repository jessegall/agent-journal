#!/bin/sh
# Runs the test suites the changed files belong to: each changed domain's suite and those of the domains that name it in
# their dependencies, one level deep, Engine for the engine and the test support, App for the rest of the app.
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
    local root=$1 files=$2 file suite name changed='' names=''
    for file in $files; do
        changed=$(with_suite "$root" "$changed" "$(suite_of "$file")")
    done
    for suite in $(echo "$changed" | tr ',' ' '); do
        for name in "$suite" $(dependents_of "$root" "$suite"); do
            names=$(with_suite "$root" "$names" "$name")
        done
    done
    printf '%s' "$names"
}

# The names with the suite added once, when phpunit.xml declares it.
with_suite() {
    local root=$1 names=$2 suite=$3
    if [ -n "$suite" ] && grep -q "<testsuite name=\"$suite\">" "$root/phpunit.xml"; then
        case ",$names," in
            *",$suite,"*) ;;
            *) names="${names:+$names,}$suite" ;;
        esac
    fi
    printf '%s' "$names"
}

# The domains whose dependencies, required or optional, name the domain of that suite.
dependents_of() {
    local root=$1 suite=$2 class
    for class in "$root"/domain/*/src/*Domain.php "$root"/domain/Core/*/src/*Domain.php; do
        if dependencies_of "$class" | grep -q "[^A-Za-z]${suite}Domain::class"; then
            basename "$(dirname "$(dirname "$class")")"
        fi
    done
}

# The lines of the domain class's dependencies method.
dependencies_of() {
    awk '/function dependencies\(/ { reading = 1 } reading { print } reading && /^    }/ { exit }' "$1"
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
