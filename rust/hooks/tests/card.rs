//! A card decides here as it does in PHP: PHP writes these cases with its own answer to each
//! (tests/Engine/States/ToolFrameDataTest.php).

#![allow(clippy::unwrap_used)]

use hooks::card::{Card, Decision, Findings};
use hooks::changes::Changes;
use hooks::hook::Event;
use hooks::shell_line::LineAnswer;
use hooks::tool::ToolUse;
use serde::Deserialize;
use serde_json::json;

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
        }
    }
}

/// What an agent that only reads gets for the tool, when its line does this to files.
fn reader_gets(tool: serde_json::Value, changes: Changes) -> Decision {
    let condition = json!({
        "origin": "anywhere", "types": ["shell", "write"], "journalTools": [], "exceptJournalTools": [],
        "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValue": null,
    });
    let rule = json!({ "type": "only_reads", "condition": condition, "text": "You only read.", "key": null });
    let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": [rule] }] })).unwrap();
    let line = LineAnswer { changes, ..LineAnswer::default() };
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
    assert_eq!(reader_gets(write(&["/tmp/a.md"]), Changes::None), Decision::Neutral);
    assert_eq!(reader_gets(json!({ "name": "Read", "type": "read" }), Changes::None), Decision::Neutral);
}

#[test]
fn a_card_with_a_word_this_program_does_not_know_is_not_read() {
    let card = r#"{"runId": "run-1", "frames": [{"rules": [{"type": "whisper", "condition": {}, "text": null}]}]}"#;

    assert!(serde_json::from_str::<Card>(card).is_err());
}
