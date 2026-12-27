//! A card decides here as it does in PHP: PHP writes these cases with its own answer to each
//! (tests/Engine/States/ToolFrameDataTest.php).

#![allow(clippy::unwrap_used)]

use hooks::card::{Card, Decision, Findings};
use hooks::hook::Event;
use hooks::tool::ToolUse;
use serde::Deserialize;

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

#[test]
fn a_card_with_a_word_this_program_does_not_know_is_not_read() {
    let card = r#"{"runId": "run-1", "frames": [{"rules": [{"type": "whisper", "condition": {}, "text": null}]}]}"#;

    assert!(serde_json::from_str::<Card>(card).is_err());
}
