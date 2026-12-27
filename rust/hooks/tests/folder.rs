//! A line is let through only when nothing in it can name a place outside the folder; PHP looks at every other one.

#![allow(clippy::unwrap_used)]

use hooks::folder::{may_leave, stays_in};
use hooks::tool::ToolUse;
use serde_json::{Value, json};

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

/// Whether the tool may leave the folder, used where the agent works.
fn leaves(sort: &str, input: Value) -> bool {
    let tool: ToolUse =
        serde_json::from_value(json!({ "name": "Tool", "type": sort, "folder": FOLDER, "input": input })).unwrap();

    may_leave(FOLDER, &tool)
}

#[test]
fn a_tool_that_reads_or_changes_files_inside_the_folder_is_let_through() {
    let whole = format!("{FOLDER}/app/a.php");

    assert!(!leaves("read", json!({ "file_path": whole })));
    assert!(!leaves("read", json!({ "path": "app", "pattern": "class \\w+..x" })));
    assert!(!leaves("read", json!({ "pattern": "**/*.vue" })));
    assert!(!leaves("write", json!({ "file_path": whole, "old_string": "../..", "new_string": "/etc" })));
    assert!(!leaves("write", json!({ "notebook_path": "a.ipynb" })));
    assert!(!leaves(
        "write",
        json!({ "command": "*** Begin Patch\n*** Update File: app/a.php\n+/etc ../\n*** End Patch" })
    ));
}

#[test]
fn a_tool_that_may_read_or_change_a_file_elsewhere_is_not() {
    assert!(leaves("read", json!({ "file_path": "/Users/ada/notes.md" })));
    assert!(leaves("read", json!({ "path": "~/plans" })));
    assert!(leaves("read", json!({ "pattern": "/Users/ada/**/*.md" })));
    assert!(leaves("write", json!({ "file_path": "app/../../a.md" })));
    assert!(leaves("write", json!({ "text": "no file named" })));
    assert!(leaves(
        "write",
        json!({ "command": "*** Begin Patch\n*** Update File: a.md\n*** Move to: /Users/ada/a.md" })
    ));
    assert!(leaves("shell", json!({ "command": "ls", "workdir": "/Users/ada" })));
    assert!(leaves("web", json!({ "url": "https://example.com" })));
}

#[test]
fn a_tool_used_from_another_folder_is_not_let_through() {
    let used_in = |folder: Option<&str>| {
        let tool: ToolUse = serde_json::from_value(
            json!({ "name": "Bash", "type": "shell", "folder": folder, "input": { "command": "ls" } }),
        )
        .unwrap();

        may_leave(FOLDER, &tool)
    };

    assert!(!used_in(Some(FOLDER)));
    assert!(used_in(Some("/Users/ada")));
    assert!(used_in(None));
}
