#!/bin/sh
# Starts the chats of a session over and over, for each driver, and says where each start finds what it reads by path:
# session-folder.sh <folder> <root of the repository>
set -u

folder=$1
root=$2
JOURNAL_BUNDLE="$folder/bundle"
JOURNAL_SERVER_FOLDER="$folder/my server"
JOURNAL_PROJECT_ROOT="$folder/project"
HOME="$folder/home"
export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT HOME
chats="$JOURNAL_SERVER_FOLDER/chats"

# What the chat's CLAUDE.md imports, from the server's folder on, and the text that stands there.
print_import() {
    local line
    read -r line < "$chats/$1/CLAUDE.md"
    printf '%s: %s\n' "$1" "${line##*my\\ server/}"
    grep '^Rule' "$JOURNAL_SERVER_FOLDER/${line##*my\\ server/}"
}

prepare_project() {
    mkdir -p "$JOURNAL_BUNDLE/commands" "$JOURNAL_PROJECT_ROOT/.agents/skills/tidy" "$chats"
    printf -- '---\nA tool of the project\n' > "$JOURNAL_BUNDLE/commands/build.md"
    printf 'Rule one.\n' > "$JOURNAL_PROJECT_ROOT/CLAUDE.md"
    printf 'Tidy up\n' > "$JOURNAL_PROJECT_ROOT/.agents/skills/tidy/SKILL.md"
}

# A chat starts as the launcher does: its own folder first, then the session of its last run: start_chat <run> <last run>
start_chat() {
    mkdir -p "$chats/$1" && use_session_folder "$chats/$1" && copy_previous_session "$chats/$1" "$2"
}

keep_session() {
    local sessions
    sessions=$(print_sessions_folder "$chats/$1" "$JOURNAL_PROJECT_ROOT")
    mkdir -p "$sessions" && printf 'a chat\n' > "$sessions/session-1.jsonl"
}

# Three starts of one session, a changed text at the last of them and a new session beside it.
start_claude() {
    start_chat run1 ''
    keep_session run1
    print_import run1
    start_chat run2 run1
    print_import run2
    printf 'Rule two.\n' > "$JOURNAL_PROJECT_ROOT/CLAUDE.md"
    start_chat run3 run2
    print_import run3
    start_chat run4 ''
    print_import run4
    ls "$JOURNAL_SERVER_FOLDER/session-folders"
}

# The folder of a session stays as long as a chat names it, however many runs before it are gone.
sweep_runs() {
    rm -rf "$chats/run1" "$chats/run2"
    remove_unused_session_folders "$chats"
    has_project_instructions "$chats/run3" && echo 'run3 reads it'
    ls "$JOURNAL_SERVER_FOLDER/session-folders"
    rm -rf "$chats/run3"
    remove_unused_session_folders "$chats"
    ls "$JOURNAL_SERVER_FOLDER/session-folders"
}

# A path Claude cannot import from gets the text itself.
start_in_odd_folder() (
    JOURNAL_SERVER_FOLDER="$folder/odd#server"
    mkdir -p "$JOURNAL_SERVER_FOLDER/chats/run5"
    use_session_folder "$JOURNAL_SERVER_FOLDER/chats/run5"
    grep '^Rule' "$JOURNAL_SERVER_FOLDER/chats/run5/CLAUDE.md"
)

# A headless child goes on in its session, and Codex finds its skills where it found them.
start_codex() {
    mkdir -p "$chats/run6" "$chats/run7"
    use_session_folder "$chats/run6"
    printf 'session 1\n' > "$chats/run6/session"
    use_session_folder "$chats/run7"
    copy_subagent_session "$chats/run7" run6
    basename "$(dirname "$(cd "$chats/run7/skills" && pwd -P)")"
    cat "$chats/run7/skills/tidy/SKILL.md"
    rm -rf "$JOURNAL_PROJECT_ROOT/.agents/skills/tidy"
    use_session_folder "$chats/run7"
    [ -e "$chats/run7/skills/tidy" ] || [ -L "$chats/run7/skills/tidy" ] || echo 'skill gone'
    ls "$JOURNAL_SERVER_FOLDER/session-folders"
}

# A child agent is given no skill that leads out of the project, by its own link or by one inside it.
start_headless_codex() {
    local skills="$JOURNAL_PROJECT_ROOT/.agents/skills" name
    mkdir -p "$chats/run8" "$folder/outside/leak" "$skills/inner" "$JOURNAL_PROJECT_ROOT/kept/own"
    ln -s "$JOURNAL_PROJECT_ROOT/kept/own" "$skills/own"
    ln -s "$folder/outside/leak" "$skills/leak"
    ln -s "$folder/outside" "$skills/inner/away"
    JOURNAL_HEADLESS=yes
    use_session_folder "$chats/run8"
    for name in "$chats/run8/skills"/*; do
        printf '%s\n' "${name##*/}"
    done
}

main() {
    local lib="$root/domain/Terminals/resources/terminal/lib" script
    prepare_project
    print_text() { printf '%s' "$1"; }
    for script in headless.sh link-files.sh run-driver.sh project-skills.sh session-folder.sh; do
        . "$lib/$script"
    done
    . "$root/resources/terminal/lib/sweep-chats.sh"
    . "$root/resources/terminal-drivers/claude/lib/project-instructions.sh"
    print_chats_folder() { printf '%s\n' "$chats"; }
    sed '/^\. /d' "$root/resources/terminal-drivers/claude/lib/drivers/claude.sh" > "$folder/claude.sh"
    sed '/^\. /d' "$root/resources/terminal-drivers/codex/lib/drivers/codex.sh" > "$folder/codex.sh"
    . "$folder/claude.sh"
    start_claude
    sweep_runs
    start_in_odd_folder
    # Codex has no way to copy a session into a chat of its own.
    . "$folder/codex.sh"
    start_codex
    start_headless_codex
}

main
