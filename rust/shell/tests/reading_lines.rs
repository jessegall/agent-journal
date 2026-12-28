//! The lines that are proven to only read, for which nobody has to look at the files of a project.

use shell::{Dialect, Outcome, Rules, ShellLine};

const RULES: &str = include_str!("../../../resources/shell/classification-rules.json");

/// What agents that only read write all day.
const READING: [&str; 36] = [
    "git grep -n \"class Chat\" -- app domain",
    "git grep -lE 'implements (A|B)' -- app | head -5",
    "git grep -n -A8 -B 2 \"function read\" -- domain",
    "git log --format='%h %ad %s' --date=short -Sreload --reverse -- app | head -2",
    "git log --oneline -5 -- composer.json | cat",
    "git show 2b3565f4174 --stat --format=%B | cat",
    "git diff dfe1e2dfacb fc875189112 -- app/Drivers | head -420",
    "git diff --name-only -M90% HEAD~3",
    "git blame -L 10,20 -- app/Kernel.php",
    "git ls-files -o --exclude-standard | wc -l",
    "git rev-list --count HEAD..main",
    "f=$(git grep -l \"class ChatPage\" -- app domain); echo $f",
    "sed -n 1,60p app/Kernel.php",
    "sed '/^use /d' app/Kernel.php | tail -60",
    "sed -n '/^final/,$p' app/Kernel.php",
    "sed -n '/function boot/,/^    }/p' app/Kernel.php",
    "sed -nE '/^(use|namespace) /!p' app/Kernel.php",
    "sed -E 's/[0-9a-z]{26}/ID/g; s#/work/#/#' lines.txt",
    "sed 's/\\/a\\/b/c/gI' lines.txt",
    "sed -n '1p; $p' lines.txt",
    "docker logs app | sed 's/^ *//' | sort | uniq -c",
    "sed '3!d' lines.txt",
    "F=$(git ls-files | head -1); echo \"$F\"",
    "LC_ALL=C grep -a words lines.txt | sort -u",
    "docker ps --format '{{.Names}}'",
    "uptime | cut -c10-",
    "git log 2>&1 | head -5",
    "ls >&2",
    "git log --format=%h -U3 -p",
    "find . -name a.txt -exec cat {} +",
    "git show HEAD@{1} --stat",
    "git diff stash@{0}..HEAD",
    "ls | xargs cat",
    "ls ${TMPDIR:-/tmp}/notes",
    "echo ${file%.php} ${file##*/} ${file/a/b}",
    "docker ps --format '{{.Names}},{{.Status}}'",
];

/// What looks the same and writes a file, starts a program or cannot be told.
const UNPROVEN: [&str; 52] = [
    "{ git log -3; } > \"$OUT\"",
    "(cat a) >> ${TMPDIR:-/tmp}/x",
    "{ ls; } > /dev/disk0",
    "(ls) > \"$(rm a.txt; echo out)\"",
    "{ cat a; } < <(rm -rf build)",
    "{ cat; } <<EOF\n$(rm a.txt)\nEOF",
    "echo 'a; rm x' | xargs -I{} /bin/sh -c 'echo {}'",
    "echo 'a; rm x' | xargs -I{} command sh -c 'echo {}'",
    "echo \"$\\\n(rm a.txt)\"",
    "git diff --output=changes.txt",
    "git log --ext-diff -p",
    "git grep -O less words",
    "git grep --open-files-in-pager=vi words",
    "git show --textconv HEAD:a.bin",
    "git -c core.pager=less log",
    "git log --some-new-option",
    "sed -i 's/a/b/' lines.txt",
    "sed -n 's/a/b/w out.txt' lines.txt",
    "sed 's/a/b/e' lines.txt",
    "sed '1e date' lines.txt",
    "sed -n '1p;w out.txt' lines.txt",
    "sed 's/[/]w out/b/' lines.txt",
    "sed -f script.sed lines.txt",
    "sed 's/a/b/' $FILE",
    "sed -n '1p' lines.txt -i",
    "GIT_PAGER=vi git log",
    "PAGER=$(which vi); git log",
    "PATH=$(pwd) git log",
    "f=$(rm lines.txt); echo $f",
    "docker exec app ls",
    "git diff >& out.txt",
    "git log >& $FILE",
    "echo rm a.txt | xargs command",
    "echo a | xargs time",
    "echo rm a.txt | xargs env time",
    "git log --format --output=out.txt",
    "git diff -U --output=out.txt",
    "git blame --reverse --output=out.txt",
    "git rev-list --filter --output=out.txt HEAD",
    "git log -n --output=out.txt",
    "git diff {--output=out.txt,HEAD}",
    "git diff {--output=\"out.txt\",HEAD}",
    "path=/tmp/x; ls",
    "S=--output=out.txt; git show ${S}",
    "echo ${a:-$(rm a.txt)}",
    "echo ${a:-`rm a.txt`}",
    "echo ${a@P}",
    "echo ${!a}",
    "echo ${a:b}",
    "echo ${a[b]}",
    "echo ${a:=b}",
    "echo ${a",
];

#[test]
fn a_line_that_only_reads_is_proven_to() -> Result<(), serde_json::Error> {
    let rules = Rules::from_json(RULES)?;
    let unproven: Vec<_> = READING.into_iter().filter(|line| !only_reads(&rules, line)).collect();

    assert!(unproven.is_empty(), "not proven to only read:\n{}", unproven.join("\n"));

    Ok(())
}

#[test]
fn a_line_that_may_write_is_never_proven_to_only_read() -> Result<(), serde_json::Error> {
    let rules = Rules::from_json(RULES)?;
    let proven: Vec<_> = UNPROVEN.into_iter().filter(|line| only_reads(&rules, line)).collect();

    assert!(proven.is_empty(), "wrongly proven to only read:\n{}", proven.join("\n"));

    Ok(())
}

fn only_reads(rules: &Rules, command: &str) -> bool {
    let line = ShellLine::read(command, Dialect::Bash);

    line.outcome == Outcome::Complete && rules.classify(&line).is_read_only()
}
