//! A card decides here as it does in PHP: PHP writes these cases with its own answer to each
//! (tests/Engine/States/ToolFrameDataTest.php).

#![allow(clippy::unwrap_used)]

use hooks::card::{Card, Decision, Findings};
use hooks::changes::Changes;
use hooks::hook::Event;
use hooks::shell_line::{LineAnswer, Running, RunningLine, answer_to};
use hooks::tool::ToolUse;
use serde::Deserialize;
use serde_json::json;
use shell::LearnedShapes;

/// A card, a tool, and what PHP answers.
#[derive(Deserialize)]
struct Case {
    name: String,
    card: serde_json::Value,
    tool: ToolUse,
    /// None when PHP leaves the tool to its states.
    response: Option<Expected>,
}

#[derive(Deserialize)]
#[serde(rename_all = "camelCase")]
struct Expected {
    decision: Decision,
    reason: Option<String>,
    context: Option<String>,
    text_keys: Vec<String>,
    #[serde(default)]
    refusal_keys: Vec<String>,
}

#[test]
fn a_card_gives_the_answer_php_gives() {
    let cases: Vec<Case> = serde_json::from_str(include_str!("../../../tests/Fixtures/ToolCards/cases.json")).unwrap();

    assert!(cases.len() > 20);

    for case in cases {
        let card: Card = serde_json::from_value(case.card).unwrap();
        let given = card.response_to(&case.tool, Event::ToolRequested, Findings::default());

        assert_eq!(given.is_some(), case.response.is_some(), "{}", case.name);

        if let (Some(given), Some(expected)) = (given, case.response) {
            let context = (!given.lines.is_empty()).then(|| given.lines.join("\n"));

            assert_eq!(given.decision, expected.decision, "{}", case.name);
            assert_eq!(given.reason, expected.reason, "{}", case.name);
            assert_eq!(context, expected.context, "{}", case.name);
            assert_eq!(given.text_keys, expected.text_keys, "{}", case.name);
            assert_eq!(given.refusal_keys, expected.refusal_keys, "{}", case.name);
        }
    }
}

#[test]
fn a_rule_for_one_record_leaves_the_same_tool_free_for_another() {
    let rule = json!({
        "type": "deny",
        "condition": {
            "origin": "journal", "types": [], "journalTools": ["roles_assign"], "exceptJournalTools": [],
            "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
            "onlyGiven": ["task-1", "task-2"],
        },
        "text": "Agree first.",
        "key": null,
    });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();
    let decision = |name: &str, input: serde_json::Value| {
        let tool = serde_json::from_value(json!({ "name": name, "type": "journal", "input": input })).unwrap();

        card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap().decision
    };

    for input in
        [json!({ "task": "task-1" }), json!({ "task": "task:task-2" }), json!({ "tasks": ["task-3", "task-2"] })]
    {
        assert_eq!(decision("mcp__journal__roles_assign", input), Decision::Deny);
    }
    for input in [json!({ "task": "task-3" }), json!({ "task": "another-task-1" }), json!({})] {
        assert_eq!(decision("mcp__journal__roles_assign", input), Decision::Neutral);
    }
    assert_eq!(decision("mcp__journal__tasks_read", json!({ "task": "task-1" })), Decision::Neutral);
}

/// What an agent that only reads gets for the tool, when its line does this to files.
fn reader_gets(tool: serde_json::Value, changes: Changes) -> Decision {
    reader_in(false, tool, LineAnswer { changes, ..LineAnswer::default() })
}

/// The same for an agent that runs in its own container or on a user's machine.
fn reader_in(is_contained: bool, tool: serde_json::Value, line: LineAnswer) -> Decision {
    let condition = json!({
        "origin": "anywhere", "types": ["shell", "write"], "journalTools": [], "exceptJournalTools": [],
        "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
    });
    let rule = json!({
        "type": "only_reads", "condition": condition, "text": "You only read.", "key": null, "isContained": is_contained,
    });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();
    let findings = Findings { line: Some(&line), ..Findings::default() };

    card.response_to(&serde_json::from_value(tool).unwrap(), Event::ToolRequested, findings).unwrap().decision
}

#[test]
fn an_agent_that_only_reads_changes_no_file_that_stays() {
    let shell = json!({ "name": "Bash", "type": "shell" });
    let write = |files: &[&str]| json!({ "name": "Write", "type": "write", "targetFiles": files });

    assert_eq!(reader_gets(shell.clone(), Changes::Some), Decision::Deny);
    assert_eq!(reader_gets(shell.clone(), Changes::Untold), Decision::Neutral);
    assert_eq!(reader_gets(shell, Changes::None), Decision::Neutral);
    assert_eq!(reader_gets(write(&["app/a.php"]), Changes::None), Decision::Deny);
    assert_eq!(reader_gets(write(&[]), Changes::None), Decision::Deny);
    assert_eq!(reader_gets(write(&["/tmp/a.md"]), Changes::None), Decision::Deny);
    assert_eq!(reader_gets(write(&["/$TMPDIR/a.md"]), Changes::None), Decision::Neutral);
    assert_eq!(reader_in(true, write(&["/tmp/a.md"]), LineAnswer::default()), Decision::Neutral);
    assert_eq!(reader_gets(json!({ "name": "Read", "type": "read" }), Changes::None), Decision::Neutral);
}

#[test]
fn a_reader_in_a_container_is_judged_by_what_the_line_changes_there() {
    let shell = json!({ "name": "Bash", "type": "shell" });
    let line = || LineAnswer { changes: Changes::Some, ..LineAnswer::default() };

    assert_eq!(reader_in(false, shell.clone(), line()), Decision::Deny);
    assert_eq!(reader_in(true, shell, line()), Decision::Neutral);
}

#[test]
fn a_card_with_a_word_this_program_does_not_know_is_not_read() {
    let card = r#"{"runId": "run-1", "frames": [{"rules": [{"type": "whisper", "condition": {}, "text": null}]}]}"#;

    assert!(serde_json::from_str::<Card>(card).is_err());
}

#[test]
fn a_pending_folder_allows_reads_and_changes_inside_the_reported_folder() {
    let rule = json!({
        "type": "folder_pending",
        "text": "The working folder is still being made ready.",
        "condition": {
            "origin": "anywhere", "types": ["shell", "write"], "journalTools": [], "exceptJournalTools": [],
            "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
        },
    });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();
    let decide = |kind, folder, input, is_read_only| {
        let line =
            LineAnswer { running: RunningLine { is_read_only, ..RunningLine::default() }, ..LineAnswer::default() };
        let findings = Findings { line: Some(&line), ..Findings::default() };
        let tool = serde_json::from_value(json!({ "type": kind, "input": input, "folder": folder })).unwrap();

        card.response_to(&tool, Event::ToolRequested, findings).unwrap().decision
    };
    let folder = Some("/work/app");

    assert_eq!(decide("read", None, json!({ "file_path": "/work/other" }), false), Decision::Neutral);
    assert_eq!(decide("write", folder, json!({ "file_path": "notes.txt" }), false), Decision::Neutral);
    assert_eq!(decide("write", folder, json!({ "file_path": "../other" }), false), Decision::Deny);
    assert_eq!(decide("write", None, json!({ "file_path": "notes.txt" }), false), Decision::Deny);
    assert_eq!(decide("shell", folder, json!({ "command": "cat ../other" }), true), Decision::Neutral);
    assert_eq!(decide("shell", folder, json!({ "command": "cp notes.txt ../other" }), false), Decision::Deny);
}

#[test]
fn a_card_refuses_written_commands_in_shell_and_processes() {
    let rule = json!({
        "type": "refused_commands",
        "condition": {
            "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [],
            "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
        },
        "refusedCommands": [
            { "program": "gh", "words": ["release", "create"], "reason": "Release." },
            { "program": "gh", "words": ["pr", "merge"], "reason": "Merge." },
            { "program": "git", "words": ["push", "*", "main"], "reason": "Push." },
            {
                "program": "gh", "words": ["api"], "reason": "Change releases.",
                "option": "--method", "optionValue": "POST", "operandContains": "/releases",
            },
        ],
    });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();
    let decision = |name, kind, command| {
        let payload = json!({ "name": name, "type": kind, "input": { "command": command } });
        let tool = serde_json::from_value(payload).unwrap();

        card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap().decision
    };

    for command in [
        "/usr/bin/gh release create v7",
        "echo ready; command gh release create v7",
        "true && env RELEASE=1 gh release create v7",
        "sudo -u deploy gh release create v7 | cat",
        "(nice -n 10 gh pr merge 9)",
        "echo $(xargs -n 1 gh pr merge 9)",
        "sh -c 'git push --force origin main'",
        "git -C /work push origin main",
        "gh pr merge -R org/repo 9",
        "gh api -X POST repos/org/repo/releases",
        "gh api repos/org/repo/releases --method=POST",
    ] {
        assert_eq!(decision("Bash", "shell", command), Decision::Deny, "{command}");
        assert_eq!(decision("mcp__journal__processes_start", "journal", command), Decision::Deny, "{command}");
    }

    for command in [
        "gh release view v7",
        "git push origin new",
        "./release.sh",
        "command -v gh release create",
        "gh api --method GET repos/org/repo/releases",
        "gh api --method POST repos/org/repo/issues",
        "echo 'gh release create v7'",
    ] {
        assert_eq!(decision("Bash", "shell", command), Decision::Neutral, "{command}");
    }
    assert_eq!(decision("mcp__journal__other", "journal", "gh pr merge 9"), Decision::Neutral);
}

/// What a card with one rule, against a push to main, says to a line in the shell and in a process.
fn push_refusals(command: &str) -> [Option<String>; 2] {
    let rule = json!({
        "type": "refused_commands",
        "condition": {
            "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [],
            "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
        },
        "refusedCommands": [{ "program": "git", "words": ["push", "*", "main"], "reason": "Push." }],
    });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();

    [("Bash", "shell"), ("mcp__journal__processes_start", "journal")].map(|(name, kind)| {
        let payload = json!({ "name": name, "type": kind, "input": { "command": command } });
        let tool = serde_json::from_value(payload).unwrap();

        card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap().reason
    })
}

#[test]
fn a_push_to_main_is_refused_in_each_spelling_and_inside_a_shell() {
    for command in [
        "git push origin main",
        "git push origin HEAD:main",
        "git push origin +main",
        "git push origin refs/heads/main",
        "git push origin heads/main",
        "git push origin feature:main",
        "git push origin +feature:refs/heads/main",
        "git push origin main other",
        "git push origin other main",
        "git push -f origin main",
        "git push -o ci.skip origin main",
        "git push --repo=origin",
        "git push --all",
        "git push --al origin",
        "git push --branches origin",
        "git push --mirror origin",
        "git push --delete origin main",
        "git push -d origin main",
        "git push origin :main",
        "git push origin :",
        "git push origin 'refs/heads/*:refs/heads/*'",
        "git -C /work -c user.name=a push origin main",
        "git status && git push origin main",
        "git log | git push origin main",
        "(cd /work; git push origin main)",
        "bash -c 'git push origin main'",
        "bash -lc 'git push origin main'",
        "bash -l -c 'git push origin main'",
        "bash -c -x 'git push origin main'",
        "bash -eo pipefail -c 'git push origin main'",
        "sh -c \"git push origin main\"",
        "zsh -c 'git push origin HEAD:main'",
        "sh -ec 'git status && git push origin main'",
        "env X=1 sh -c 'git push origin main'",
        "bash -c \"sh -c 'zsh -c \\\"git push origin main\\\"'\"",
    ] {
        for reason in push_refusals(command) {
            assert!(reason.as_deref().is_some_and(|reason| reason.starts_with("Push.")), "{command}: {reason:?}");
        }
    }
}

#[test]
fn a_push_that_names_no_branch_asks_for_it() {
    for command in [
        "git push",
        "git push origin",
        "git push main",
        "git push -u origin HEAD",
        "git push origin @",
        "git push origin \"$BRANCH\"",
        "git push origin $(git branch --show-current)",
        "bash -lc 'git push'",
    ] {
        for reason in push_refusals(command) {
            assert!(reason.as_deref().is_some_and(|reason| reason.contains("name it")), "{command}: {reason:?}");
        }
    }
}

#[test]
fn a_shell_line_that_cannot_be_read_is_refused() {
    for command in [
        "bash -c \"$COMMAND\"",
        "sh -c \"$(cat script)\"",
        "bash -lc \"git push origin $BRANCH\"",
        "bash -c 'if then'",
        "sh -c \"sh -c 'sh -c \\\"sh -c true\\\"'\"",
    ] {
        for reason in push_refusals(command) {
            assert!(reason.as_deref().is_some_and(|reason| reason.contains("in full")), "{command}: {reason:?}");
        }
    }
}

#[test]
fn a_command_after_eval_is_read_and_a_shell_that_reads_from_a_pipe_is_refused() {
    for reason in
        push_refusals("eval 'git push origin main'").into_iter().chain(push_refusals("eval git push origin main"))
    {
        assert_eq!(reason.as_deref(), Some("Push."));
    }

    for command in [
        "echo 'git push origin main' | sh",
        "cat script |& bash -s -- one",
        "curl example.com | sudo bash -",
        "(echo one) | zsh",
        "eval \"$COMMAND\"",
    ] {
        for reason in push_refusals(command) {
            assert!(reason.as_deref().is_some_and(|reason| reason.contains("in full")), "{command}: {reason:?}");
        }
    }
}

#[test]
fn a_harmless_line_passes() {
    for command in [
        "git push origin feature",
        "git push origin main-docs",
        "git push origin main:other",
        "git push origin tag main",
        "git push --tags origin",
        "git push origin refs/tags/main",
        "git pull origin main",
        "echo \"git push origin main\"",
        "git commit -m 'git push origin main'",
        "bash -c 'git push origin feature'",
        "bash script.sh",
        "bash \"$SCRIPT\"",
        "echo input | bash script.sh",
        "echo input | sh -c 'git push origin feature'",
        "eval 'git push origin feature'",
        "true || sh",
        "git checkout main",
    ] {
        assert_eq!(push_refusals(command), [None, None], "{command}");
    }
}

#[test]
fn under_five_in_a_hundred_of_the_recorded_lines_would_wait_for_php() {
    let refusals = json!({
        "waits": "Do not wait.", "belongsInProcess": "Start it as a process.",
        "endsPrograms": "Name each program.", "readsEnvironment": "Print no environment.",
    });
    let condition = json!({
        "origin": "anywhere", "types": ["shell"], "journalTools": [], "exceptJournalTools": [], "folders": [],
        "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
    });
    let rule = json!({ "type": "shell_line", "condition": condition, "text": null, "lineRefusals": refusals });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();
    let running = Running { takes_rewritten_lines: true, is_unrestricted: true, follows_in: None };
    let recorded = include_str!("../../../tests/Engine/Fixtures/ShellCorpus/cases.jsonl");
    let (mut lines, mut refused, mut waiting) = (0, 0, 0);

    for case in recorded.lines() {
        let source = serde_json::from_str::<serde_json::Value>(case).unwrap().get("source").unwrap().clone();
        let line = answer_to(source.as_str().unwrap(), &LearnedShapes::default(), running);
        let tool = json!({ "name": "Bash", "type": "shell", "input": { "command": source } });
        let tool = serde_json::from_value(tool).unwrap();
        let findings = Findings { line: line.as_ref(), ..Findings::default() };
        let Some(response) = card.response_to(&tool, Event::ToolRequested, findings) else { continue };

        lines += 1;
        refused += u32::from(response.decision == Decision::Deny);
        waiting += u32::from(response.decision == Decision::Deny && !response.is_lasting);
    }

    println!("{lines} recorded lines: {refused} refused, {waiting} of those would wait for PHP");

    assert!(lines > 1000);
    assert!(refused > 0);
    assert!(waiting * 100 < lines * 5);
}

#[test]
fn a_refused_command_brings_the_key_of_its_rule() {
    let condition = json!({
        "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [], "folders": [],
        "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
    });
    let command = json!({ "program": "git", "words": ["push"], "reason": "Read first.", "key": "skill-1" });
    let rule = json!({ "type": "refused_commands", "condition": condition, "refusedCommands": [command] });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();

    for line in ["git -C /work push", "env X=1 git push", "sh -c 'git push'", "echo git push"] {
        let tool = json!({ "name": "Bash", "type": "shell", "input": { "command": line } });
        let tool = serde_json::from_value(tool).unwrap();
        let response = card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap();
        let keys: &[&str] = if line.starts_with("echo") { &[] } else { &["skill-1"] };

        assert_eq!(response.refusal_keys, keys, "{line}");
    }
}

#[test]
fn a_rule_about_endings_reads_the_files_of_a_patch() {
    let condition = json!({
        "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [], "folders": [],
        "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [], "pathEndings": [".test.ts"],
    });
    let rule = json!({ "type": "deny", "condition": condition, "text": "Read first." });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();
    let decide = |input| {
        let tool = serde_json::from_value(json!({ "name": "apply_patch", "type": "write", "input": input })).unwrap();

        card.response_to(&tool, Event::ToolRequested, Findings::default()).map(|response| response.decision)
    };
    let patch = |file: &str| json!({ "command": format!("*** Begin Patch\n*** Update File: {file}\n*** End Patch") });

    assert_eq!(decide(patch("src/a.test.ts")), Some(Decision::Deny));
    assert_eq!(decide(patch("src/a.ts")), Some(Decision::Neutral));
    assert_eq!(decide(json!({})), None);
}

#[test]
fn only_the_field_a_rule_names_leaves_a_tool_out_and_only_with_exactly_a_value() {
    let rule = json!({
        "type": "deny",
        "condition": {
            "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [],
            "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": { "messages_create": "to" },
            "givenValues": ["chat1", "inbox:chat1"],
        },
        "text": "Only talk.",
    });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();
    let decision = |input: serde_json::Value| {
        let payload = json!({ "name": "mcp__journal__messages_create", "type": "journal", "input": input });
        let tool = serde_json::from_value(payload).unwrap();

        card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap().decision
    };

    for input in [json!({ "to": "chat1", "body": "About task 01j0" }), json!({ "to": "inbox:chat1" })] {
        assert_eq!(decision(input.clone()), Decision::Neutral, "{input}");
    }

    for input in [
        json!({ "to": "agent2", "body": "See inbox:chat1" }),
        json!({ "to": "agent2", "repliesToMessage": "chat1" }),
        json!({ "to": ["chat1"] }),
        json!({ "to": "agent:chat1" }),
        json!({ "inbox": "chat1", "to": "agent2" }),
    ] {
        assert_eq!(decision(input.clone()), Decision::Deny, "{input}");
    }
}

#[test]
fn a_refused_command_is_not_hidden_in_a_line_that_is_not_read() {
    let rule = json!({
        "type": "refused_commands",
        "condition": {
            "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [],
            "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
        },
        "refusedCommands": [{
            "program": "git", "words": ["push", "*", "main"], "reason": "Not to main.",
            "option": null, "optionValue": null, "operandContains": null,
        }],
    });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();
    let decision = |command: &str| {
        let payload = json!({ "name": "Bash", "type": "shell", "input": { "command": command } });
        let tool = serde_json::from_value(payload).unwrap();

        card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap().decision
    };

    for command in [
        "GIT push origin main".to_owned(),
        "G=git; $G push origin main".to_owned(),
        "case x in x) git push origin main;; esac".to_owned(),
        "git push origin main; ls *(N)".to_owned(),
        format!("{}git push origin main", ":;".repeat(1_025)),
        format!("{}git push origin main{}", "( ".repeat(33), " )".repeat(33)),
    ] {
        assert_eq!(decision(&command), Decision::Deny, "{command}");
    }

    for command in [
        "git add . && git commit -m \"a: b\"",
        "for f in src/*.ts; do cat \"$f\"; done",
        "case $1 in a) ls;; esac",
        "cd src && ls",
    ] {
        assert_eq!(decision(command), Decision::Neutral, "{command}");
    }
}

/// PHP reads the same table (Tests\Engine\Shell\RefusedLineMatcherTest).
#[test]
fn a_rule_lets_through_a_command_with_one_of_its_options() {
    let table: serde_json::Value =
        serde_json::from_str(include_str!("../../../tests/Fixtures/ToolCards/unless-options.json")).unwrap();
    let rule = json!({
        "type": "refused_commands",
        "condition": {
            "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [],
            "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
        },
        "refusedCommands": table.get("rules"),
    });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();

    for row in table.get("commands").and_then(serde_json::Value::as_array).unwrap() {
        let tool = json!({ "name": "Bash", "type": "shell", "input": { "command": row["command"] } });
        let tool = serde_json::from_value(tool).unwrap();
        let decision = card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap().decision;

        assert_eq!(decision == Decision::Deny, row["refused"] == true, "{}", row["command"]);
    }
}
