//! The lines that are proven to only read, for which nobody has to look at the files of a project.

use shell::{Dialect, Rules, ShellLine};

const RULES: &str = include_str!("../../../resources/shell/classification-rules.json");

/// What agents that only read write all day.
const READING: [&str; 63] = [
    "ls 2>&-",
    "[ \"$n\" -gt 3 ]",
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
    "docker compose ps --format json | jq .",
    "docker compose logs --tail 50 app",
    "docker compose config --services",
    "stdbuf -oL git log -3 | cat",
    "command -v git",
    "command -V git",
    "php --version",
    "node --version | cut -c2-3",
    "uniq lines.txt",
    "seq 1 10 | tail -2",
    "tree -L 2 app",
    "file -b app/a.php",
    "base64 -d key.txt | wc -c",
    "env | sort",
    "for f in app/*.php; do wc -l $f; done",
    "for f in a b\ndo\n  [ -f $f ] || continue\n  head -3 $f\ndone | sort",
    "for n in 1 2; do if [ $n = 1 ]; then ls; elif true; then pwd; else break; fi; done 2>/dev/null",
    "for f in $(git ls-files app); do cat $f; done; echo end",
    "git ls-files | while read f; do grep -c x \"$f\"; done",
    "while IFS= read -r line; do echo \"$line\"; done < lines.txt",
    "if [ -f a ]; then cat a; else echo none; fi",
    "if ! git diff --quiet; then git diff --stat; fi",
    "until git diff --quiet; do sleep 1; done",
    "echo $(for f in a b; do cat $f; done)",
    "for f; do cat $f; done",
];

/// What looks the same and writes a file, starts a program or cannot be told.
const UNPROVEN: [&str; 91] = [
    "x=abc; b='x[$(rm a.txt)]'; echo $x[$b]",
    "x=abc; b='x[$(rm a.txt)]'; echo \"$x[b]\"",
    "echo $1[$b]",
    "echo $@[$b]",
    "git log > -",
    "ls >> -",
    "[[ 'a[$(touch made)]' -eq 0 ]]",
    "i='a[$(rm x)]'; [[ $i -eq 0 ]]",
    "[ -v 'a[$(rm x)]' ]",
    "test -v \"$name\"",
    "{ git log -3; } > \"$OUT\"",
    "(cat a) >> ${TMPDIR:-/tmp}/x",
    "{ ls; } > /dev/disk0",
    "(ls) > \"$(rm a.txt; echo out)\"",
    "{ cat a; } < <(rm -rf build)",
    "{ cat; } <<EOF\n$(rm a.txt)\nEOF",
    "echo 'a; rm x' | xargs -I{} /bin/sh -c 'echo {}'",
    "echo 'a; rm x' | xargs -I{} command sh -c 'echo {}'",
    "echo \"$\\\n(rm a.txt)\"",
    "uniq lines.txt out.txt",
    "tree -o out.txt app",
    "file -C -m magic",
    "base64 -i a.txt -o out.txt",
    "docker compose config -o out.yaml",
    "timeout 10 rm a.txt",
    "env GIT_PAGER=vi git log",
    "env -i PATH=/tmp/x ls",
    "env -S 'rm a.txt'",
    "./build --version",
    "for f in *.tmp; do rm $f; done",
    "for f in $(rm a.txt); do cat a; done",
    "for PATH in /tmp/x; do ls; done",
    "for path in /tmp/x; do ls; done",
    "for f in a; do cat $f; done > out.txt",
    "for f in a; do cat $f > out.txt; done",
    "for f in a; do cat $f; done > $OUT",
    "for f in a; do cat $f",
    "for f in a; do $f; done",
    "for ((i=0; i<3; i++)); do ls; done",
    "while read f; do rm \"$f\"; done",
    "while read PATH; do ls; done",
    "while read -r $NAME; do ls; done",
    "while true; do ls; done < <(rm a.txt)",
    "if rm a; then ls; fi",
    "if ls; then cat a; elif ls; then rm a; fi",
    "case a in a) rm a;; esac",
    "clean() { rm a.txt; }; for f in a; do clean; done",
    "select f in a; do cat $f; done",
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

    rules.proves_reading(&line, &rules.classify(&line), Dialect::Bash)
}
