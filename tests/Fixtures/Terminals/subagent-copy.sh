#!/bin/sh
# Makes the copy of a subagent, leaves work in it or not, ends it, and tells what is left: subagent-copy.sh <folder>
# <root of the repository> <nothing|a file|a commit>
set -u

HOME=$1
JOURNAL_PROJECT_ROOT="$1/project"
SUBAGENT_BRANCH=journal/ada-1
SUBAGENT_PARENT_ROOT=$JOURNAL_PROJECT_ROOT
export HOME

mkdir -p "$JOURNAL_PROJECT_ROOT"
cd "$JOURNAL_PROJECT_ROOT" || exit 1
git init -q
git config user.email ada@example.com
git config user.name Ada
printf 'AGENTS.md\n/.claude\n' > .gitignore
git add .gitignore
git commit -q -m start
printf 'the guidelines\n' > AGENTS.md
mkdir -p .claude/skills/memory .claude/skills/journal-old .claude/worktrees/other
printf 'a skill\n' > .claude/skills/memory/SKILL.md
printf 'an old journal skill\n' > .claude/skills/journal-old/SKILL.md
printf '{}\n' > .claude/settings.local.json

. "$2/domain/Terminals/resources/terminal/lib/headless.sh"

JOURNAL_PROJECT_ROOT=$(prepare_subagent_folder "$SUBAGENT_BRANCH") || exit 1
cd "$JOURNAL_PROJECT_ROOT" || exit 1
printf 'on %s\n' "$(git branch --show-current)"
[ -f AGENTS.md ] && [ -f .claude/skills/memory/SKILL.md ] && echo 'guides copied'
[ -e .claude/worktrees ] || [ -e .claude/settings.local.json ] && echo 'local files copied'
[ -e .claude/skills/journal-old ] || [ -e "$SUBAGENT_PARENT_ROOT/.claude/skills/journal-old" ] && echo 'old journal skills kept'
case "$3" in
    'a file') echo work > work.txt ;;
    'a commit') git commit -q --allow-empty -m work ;;
esac
remove_finished_copy
[ -d "$JOURNAL_PROJECT_ROOT" ] && echo 'copy kept'
git -C "$SUBAGENT_PARENT_ROOT" show-ref --quiet "$SUBAGENT_BRANCH" && echo 'branch kept'
JOURNAL_PROJECT_ROOT=$SUBAGENT_PARENT_ROOT
cd "$(prepare_subagent_folder "$SUBAGENT_BRANCH")" && printf 'again on %s\n' "$(git branch --show-current)"
