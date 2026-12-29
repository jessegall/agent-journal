#!/bin/sh
# Makes the copy of a subagent and that of a chat started in a separate copy, of a project that names extra files, then
# takes the subagent's copy away and starts it again: extra-files-copy.sh <folder> <root of the repository>
set -u

HOME=$1
JOURNAL_PROJECT_ROOT="$1/project"
export HOME

mkdir -p "$JOURNAL_PROJECT_ROOT/config" "$1/outside" "$1/server"
cd "$JOURNAL_PROJECT_ROOT" || exit 1
git init -q -b main
git config user.email ada@example.com
git config user.name Ada
printf '.env\nprivate.key\nmissing.key\nlink\nlast.key\n' > .gitignore
git add .gitignore
git commit -q -m start
printf 'KEY=one\n' > .env
printf 'theirs\n' > private.key
chmod 000 private.key
printf 'outside\n' > "$1/outside/secret"
ln -s "$1/outside/secret" link
printf 'last\n' > last.key

JOURNAL_BUNDLE="$1/bundle"
JOURNAL_SERVER_FOLDER="$1/server"
printf 'http://journal\n' > "$JOURNAL_SERVER_FOLDER/origin"
mkdir -p "$JOURNAL_BUNDLE/lib/project-guides"
cp "$2/resources/terminal-drivers/claude/lib/project-guides/claude.txt" "$JOURNAL_BUNDLE/lib/project-guides/"
cp "$2/domain/Projects/resources/checkout/lib/extra-files.sh" "$JOURNAL_BUNDLE/lib/"
. "$2/domain/Projects/resources/checkout/lib/agent-guides.sh"
. "$2/resources/terminal/lib/copies-folder.sh"
. "$2/domain/Terminals/resources/terminal/lib/clean-copy.sh"
. "$2/domain/Terminals/resources/terminal/lib/headless.sh"
. "$2/domain/Terminals/resources/terminal/lib/run-driver.sh"

# The journal, which writes down what it is told.
send_signed() {
    for told in "$@"; do :; done
    printf '%s\n' "$told" >> "$HOME/told"
}

show_copy() {
    for file in .env missing.key link last.key; do
        [ ! -e "$1/$file" ] || printf '%s\n' "$file"
    done
}

START_TOKEN=token
START_EXTRA_FILES=$(printf '.env\nprivate.key\nmissing.key\nlink\nlast.key')
START_PREVIOUS_RUN=
copy=$(prepare_subagent_folder journal/ada-1) || exit 1
echo 'subagent:'
show_copy "$copy"
printf 'changed\n' > "$copy/.env"
prepare_subagent_folder journal/ada-1 > /dev/null || exit 1
printf 'kept %s\n' "$(cat "$copy/.env")"
[ -f "$HOME/told" ] || echo 'nothing told'
git worktree remove --force "$copy" || exit 1
START_PREVIOUS_RUN=01previous
prepare_subagent_folder journal/ada-1 > /dev/null || exit 1
printf 'made anew %s\n' "$(cat "$copy/.env")"
prepare_subagent_folder journal/ada-1 > /dev/null || exit 1
cat "$HOME/told"
echo 'chat:'
show_copy "$(make_copy_folder)"
