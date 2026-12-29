#!/bin/sh
# Starts an agent as far as its driver and prints each program the start ran, one a line:
# agent-start-programs.sh <folder> <root of the repository>
set -u

folder=$1
root=$2
JOURNAL_BUNDLE="$folder/bundle"
JOURNAL_SERVER_FOLDER="$folder/server"
JOURNAL_PROJECT_ROOT="$folder/project"
JOURNAL_ORIGIN_FILE="$folder/origin"
export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT JOURNAL_ORIGIN_FILE

mkdir -p "$JOURNAL_BUNDLE/bin" "$JOURNAL_BUNDLE/programs" "$JOURNAL_SERVER_FOLDER" "$JOURNAL_PROJECT_ROOT" "$folder/counted"
: > "$JOURNAL_BUNDLE/bin/journal-command-executor"
: > "$JOURNAL_BUNDLE/programs/docker"
: > "$JOURNAL_BUNDLE/programs/pkill"
: > "$JOURNAL_BUNDLE/programs/killall"
values='{"driver":"sh","driverLabel":"Shell","token":"t","loginKey":"k","session":"run2","model":"m","effort":"low"}'

print_text() { printf '%s' "$1"; }
for script in headless run-driver start-screen; do
    . "$root/domain/Terminals/resources/terminal/lib/$script.sh"
done
load_driver() { return 0; }
prepare_driver() { return 0; }
remember_run() { return 0; }
copy_flags() { return 0; }
name_temporary_folder() { return 0; }
run_driver() { return 0; }

programs='cat chmod cut date grep head jq ln mkdir mktemp ps rm sed tail tr wc'
for program in $programs; do
    real=$(command -v "$program")
    printf '#!/bin/sh\necho %s >> "%s"\nexec "%s" "$@"\n' "$program" "$folder/ran" "$real" > "$folder/counted/$program"
done
chmod +x "$folder/counted"/*
: > "$folder/ran"
printf '%s' "$values" > "$folder/values"
PATH="$folder/counted:$PATH"

start_subagent http://journal.test < "$folder/values"

PATH=${PATH#*:}
cat "$folder/ran"
