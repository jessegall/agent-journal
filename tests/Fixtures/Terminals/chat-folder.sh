#!/bin/sh
# Fills the folder of a chat that goes on in the session of its last run, for each driver, and says what stands there:
# chat-folder.sh <folder> <root of the repository>
set -u

folder=$1
root=$2
JOURNAL_BUNDLE="$folder/bundle"
JOURNAL_SERVER_FOLDER="$folder/server"
JOURNAL_PROJECT_ROOT="$folder/my project"
HOME="$folder/home"
export JOURNAL_BUNDLE JOURNAL_SERVER_FOLDER JOURNAL_PROJECT_ROOT HOME
chats="$JOURNAL_SERVER_FOLDER/chats"

is_one_file() { [ "$(print_file_id "$1")" = "$(print_file_id "$2")" ]; }

prepare_folder() {
    mkdir -p "$JOURNAL_BUNDLE/commands" "$chats/run1" "$chats/run2" "$JOURNAL_PROJECT_ROOT/.claude/skills/tidy" \
        "$JOURNAL_PROJECT_ROOT/.agents/skills/plans"
    ln -s "$root/domain/Terminals/resources/terminal/lib" "$JOURNAL_BUNDLE/lib"
    printf 'Tidy up\n' > "$JOURNAL_PROJECT_ROOT/.claude/skills/tidy/SKILL.md"
    printf 'Of the project\n' > "$JOURNAL_PROJECT_ROOT/.agents/skills/plans/SKILL.md"
    printf -- '---\nOf the journal\n' > "$JOURNAL_BUNDLE/commands/plans.md"
}

# A subagent takes all of its last run along, also what stands deep in a folder.
link_subagent() {
    mkdir -p "$chats/run1/projects/work/session-1/results"
    printf 'first\n' > "$chats/run1/projects/work/session 1.jsonl"
    printf 'result\n' > "$chats/run1/projects/work/session-1/results/one.txt"
    printf 'session 1\n' > "$chats/run1/session"
    copy_subagent_session "$chats/run2" run1
    cat "$chats/run2/resumed" "$chats/run2/projects/work/session-1/results/one.txt"
    is_one_file "$chats/run1/projects/work/session 1.jsonl" "$chats/run2/projects/work/session 1.jsonl" && echo 'one transcript'
}

# A chat goes on in its newest session, and is found by its newest run.
link_chat() {
    local sessions
    sessions=$(print_sessions_folder "$chats/run3" "$JOURNAL_PROJECT_ROOT")
    mkdir -p "$sessions" "$chats/run4" "$chats/run5"
    printf 'a chat\n' > "$sessions/session-3.jsonl"
    copy_run_session "$chats/run4" "$chats/run3" "$JOURNAL_PROJECT_ROOT"
    find_session_run "$JOURNAL_PROJECT_ROOT" session-3
    # One carried on in another chat stays a copy of its own.
    copy_driver_session "$chats/run5" "$JOURNAL_PROJECT_ROOT" session-3
    find_session_run "$JOURNAL_PROJECT_ROOT" session-3
}

# A run that goes on finds the temporary files of the last one; afterwards the folder from before counts again.
use_temporary_folders() {
    mkdir -p "$chats/01man2y684293d1728s25ysnqt" "$chats/01man2y684293d1728s25ysnqv"
    TMPDIR=/before
    name_temporary_folder "$chats/01man2y684293d1728s25ysnqt" "$chats" ''
    enter_temporary_folder "$chats/01man2y684293d1728s25ysnqt"
    printf 'kept\n' > "$TMPDIR/left"
    [ "$(cat "$TMPDIR.run")" = "$$" ] && echo 'in use'
    leave_temporary_folder /before
    printf '%s\n' "$TMPDIR"
    name_temporary_folder "$chats/01man2y684293d1728s25ysnqv" "$chats" 01man2y684293d1728s25ysnqt
    enter_temporary_folder "$chats/01man2y684293d1728s25ysnqv"
    cat "$TMPDIR/left"
}

main() {
    # The scripts of the drivers read the shared ones from the bundle; those of the project are not needed here.
    prepare_folder
    . "$root/resources/terminal/lib/copies-folder.sh"
    . "$root/domain/Terminals/resources/terminal/lib/clean-copy.sh"
    . "$root/domain/Terminals/resources/terminal/lib/headless.sh"
    . "$root/domain/Terminals/resources/terminal/lib/link-files.sh"
    . "$root/domain/Terminals/resources/terminal/lib/running-chats.sh"
    . "$root/resources/terminal/lib/temporary-folder.sh"
    . "$root/domain/Terminals/resources/terminal/lib/project-skills.sh"
    print_chats_folder() { printf '%s\n' "$chats"; }
    sed '/^\. /d' "$root/resources/terminal-drivers/claude/lib/drivers/claude.sh" > "$folder/claude.sh"
    sed '/^\. /d' "$root/resources/terminal-drivers/codex/lib/drivers/codex.sh" > "$folder/codex.sh"
    . "$folder/claude.sh"
    link_subagent
    link_chat
    use_temporary_folders
    set_claude_folders
    printf '%s\n' "${CLAUDE_CODE_TMPDIR#"$HOME"/}"
    printf '%s\n' "${CLAUDE_CODE_PLUGIN_CACHE_DIR#"$folder"/}"
    link_project_skills "$JOURNAL_PROJECT_ROOT/.claude/skills" "$chats/run2/skills"
    cat "$chats/run2/skills/tidy/SKILL.md"

    . "$folder/codex.sh"
    . "$root/resources/terminal-drivers/codex/lib/sign-ins/codex.sh"
    link_project_skills "$JOURNAL_PROJECT_ROOT/.agents/skills" "$chats/run2/skills"
    write_project_tool_skills "$chats/run2/skills"
    cat "$JOURNAL_PROJECT_ROOT/.agents/skills/plans/SKILL.md"
    grep 'Of the' "$chats/run2/skills/plans/SKILL.md"
    ln -s "$folder/home/auth.json" "$chats/run2/auth.json"
    forget_run "$chats/run2"
    [ -L "$chats/run2/auth.json" ] || echo 'no sign-in left'
}

main
