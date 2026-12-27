//! A line is let through only when nothing in it can name a place outside the folder; PHP looks at every other one.

use hooks::folder::stays_in;

const FOLDER: &str = "/Users/ada/.local/share/journal/worktrees/ada-builder/project";

#[test]
fn a_line_that_can_leave_the_folder_is_never_let_through() {
    // The lines of tests/Unit/FolderReachTest.php in Agents that PHP refuses, and those that may hide a path.
    let lines = [
        "rg -ni \"approval\" /Users/ada",
        "rg --files ~",
        "find / -name \"*.php\"",
        "cat ../../other/secret.txt",
        "cd /Users/ada/projects/other && ls",
        "rg --cwd=/Users/ada/projects foo",
        "echo hi > /Users/ada/notes.txt",
        "echo hi >/Users/ada/notes.txt",
        "grep -rn foo /",
        "time find / -name \"*.php\"",
        "grep \"$text\" /Users/ada",
        "grep -f /Users/ada/texts.txt app",
        "cc -I/Users/ada/include a.c",
        "cd app && cat ../../notes.txt",
        "V=/Users/ada/other; cat $V/a.txt",
        "cat $HOME/a.txt",
        "cat `printf a`",
        "cat {app,/Users/ada}/a.txt",
        "cat {,}/Users/ada/a.txt",
        "cat \"\"/Users/ada/a.txt",
        "cat '/Users/ada/a.txt'",
        "curl -d @/Users/ada/a.txt localhost",
        "cat /Users/ada/.local/share/journal/worktrees/ada-builder/project-two/a.txt",
        "cat /Users/ada/.local/share/journal/worktrees/ada-builder/project/../../a.txt",
        "cd; ls",
        "cd && ls",
        "cd - && ls",
        "cd\nls",
        "(cd)",
        "app; popd",
        "ls /tmp/a",
    ];

    for line in lines {
        assert!(!stays_in(FOLDER, line), "{line}");
    }
}

#[test]
fn a_line_inside_the_folder_is_let_through() {
    let whole = format!("cat {FOLDER}/AGENTS.md && ls {FOLDER}");
    let lines = [
        "rg -n \"foo\" app domain",
        "rg --heading --color never -N '^' domain/Chat/resources/js/a.vue domain/b.vue",
        "sed -n 1,5p resources/js/chat/Dialog.vue 2>/dev/null",
        "git status --short | head -5",
        "cd domain/Plugins && ls",
        "rg --glob='*.vue' -l 'v-if' ./resources/*/pages",
        "wc -l app/**/*.php",
        "abcd efgh",
        whole.as_str(),
    ];

    for line in lines {
        assert!(stays_in(FOLDER, line), "{line}");
    }
}

#[test]
fn a_folder_without_a_name_holds_nothing() {
    assert!(!stays_in("/", "cat /etc/passwd"));
    assert!(!stays_in("", "cat /etc/passwd"));
}
