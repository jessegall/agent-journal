#!/bin/sh
# Makes the copy of a subagent, installs a library in it, and starts the subagent again, once in its copy and once after
# that was taken away: subagent-copy.sh <folder> <root of the repository>
set -u

HOME=$1
JOURNAL_PROJECT_ROOT="$1/project"
branch=journal/ada-1
project=$JOURNAL_PROJECT_ROOT
export HOME

mkdir -p "$JOURNAL_PROJECT_ROOT"
cd "$JOURNAL_PROJECT_ROOT" || exit 1
git init -q -b main
git config user.email ada@example.com
git config user.name Ada
printf 'AGENTS.md\n/.claude\n/.agents\n/.codex\n/vendor\n' > .gitignore
git add .gitignore
git commit -q -m start
printf 'the guidelines\n' > AGENTS.md
mkdir -p .claude/skills/memory .claude/skills/journal-old .claude/worktrees/other .agents/skills/journal-old .codex
printf 'a skill\n' > .claude/skills/memory/SKILL.md
printf 'an old journal skill\n' > .claude/skills/journal-old/SKILL.md
printf '{}\n' > .claude/settings.local.json
printf 'lock\n' > .claude/settings.lock
printf 'codex guide\n' > .codex/config.toml

JOURNAL_BUNDLE="$1/bundle"
mkdir -p "$JOURNAL_BUNDLE/lib/project-guides"
cp "$2/resources/terminal-drivers/claude/lib/project-guides/claude.txt" "$JOURNAL_BUNDLE/lib/project-guides/"
cp "$2/resources/terminal-drivers/codex/lib/project-guides/codex.txt" "$JOURNAL_BUNDLE/lib/project-guides/"
. "$2/domain/Projects/resources/checkout/lib/agent-guides.sh"
. "$2/resources/terminal/lib/copies-folder.sh"
. "$2/domain/Terminals/resources/terminal/lib/clean-copy.sh"
. "$2/domain/Terminals/resources/terminal/lib/headless.sh"

copy=$(prepare_subagent_folder "$branch") || exit 1
cd "$copy" || exit 1
printf 'on %s\n' "$(git branch --show-current)"
[ -f AGENTS.md ] && [ -f .claude/skills/memory/SKILL.md ] && [ -f .codex/config.toml ] && echo 'guides copied'
for item in .claude/worktrees .claude/settings.local.json .claude/settings.lock; do
    [ ! -e "$item" ] || echo 'local file copied'
done
for item in .claude/skills/journal-old .agents/skills/journal-old; do
    [ ! -e "$item" ] && [ ! -e "$project/$item" ] || echo 'old journal skill kept'
done
mkdir vendor
: > vendor/library
[ "$(prepare_subagent_folder "$branch")" = "$copy" ] && [ -f "$copy/vendor/library" ] && echo 'library kept'
git -C "$project" commit -q --allow-empty -m second
git -C "$project" branch lamps
git -C "$project" reset -q --hard HEAD~1
other=$(prepare_subagent_folder journal/bob-2 lamps) || exit 1
printf 'from %s and %s\n' "$(git -C "$copy" config branch.journal/ada-1.journalBase)" \
    "$(git -C "$other" config branch.journal/bob-2.journalBase)"
[ "$(git -C "$other" rev-parse HEAD)" = "$(git -C "$project" rev-parse lamps)" ] && echo 'starts at its parent'
START_START_COMMIT=$(git -C "$project" rev-parse --short lamps)
pinned=$(prepare_subagent_folder journal/fay-6 main) || exit 1
[ "$(git -C "$pinned" rev-parse HEAD)" = "$(git -C "$project" rev-parse lamps)" ] && echo 'starts at the named commit'
START_START_COMMIT=
git -C "$project" worktree remove "$copy"
cd "$(prepare_subagent_folder "$branch")" && printf 'again on %s\n' "$(git branch --show-current)"
# One whose folder is not there yet, as another agent makes it at this moment, stays known; its own agent makes it again.
gone=$(prepare_subagent_folder journal/cas-3) || exit 1
rm -rf "$gone"
prepare_subagent_folder journal/dot-4 > /dev/null || exit 1
git -C "$project" worktree list | grep -q cas-3 && echo 'one that is being made stays known'
prepare_subagent_folder journal/cas-3 > /dev/null && [ -f "$gone/.gitignore" ] && echo 'made again'
JOURNAL_PROJECT_ROOT="$1/no-repository"
mkdir -p "$JOURNAL_PROJECT_ROOT"
prepare_subagent_folder journal/eve-5 || echo 'no empty copy'
[ ! -e "$(print_subagent_copy journal/eve-5)" ] || echo 'an empty folder is left'
