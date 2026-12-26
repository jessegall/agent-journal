//! A hook is read here and answered as in PHP, which writes these cases (tests/Drivers/JsonHookProtocolTest.php).

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

use std::collections::HashMap;

use hooks::card::{Decision, Response};
use hooks::hook::{Hook, Program};
use hooks::reply::Reply;
use hooks::tool::{ToolType, ToolUse};
use serde::{Deserialize, Serialize};
use serde_json::Value;

#[derive(Deserialize)]
struct Case {
    name: String,
    program: String,
    project: String,
    payload: Value,
    tool: ToolUse,
    command: Option<String>,
    replies: Vec<Answered>,
}

/// A response with the reply PHP makes of it.
#[derive(Deserialize)]
#[serde(rename_all = "camelCase")]
struct Answered {
    decision: Decision,
    reason: Option<String>,
    lines: Vec<String>,
    shell_line: Option<String>,
    reply: Value,
    /// The reply when the user sees the lines too.
    shown_reply: Value,
}

#[test]
fn a_hook_is_read_and_answered_as_in_php() {
    let cases: Vec<Case> = serde_json::from_str(include_str!("../../../tests/Fixtures/ToolCards/hooks.json")).unwrap();
    let journal_types = HashMap::from([("folder_write".to_owned(), ToolType::Write)]);

    assert!(cases.len() > 15);

    for case in cases {
        let program = Program::named(&case.program).unwrap();
        let body = serde_json::to_vec(&case.payload).unwrap();
        let hook = Hook::read(program, &body, Some(&case.project), &journal_types).unwrap();

        assert_eq!(hook.tool.name, case.tool.name, "{}", case.name);
        assert_eq!(hook.tool.sort, case.tool.sort, "{}", case.name);
        assert_eq!(hook.tool.is_tool_search, case.tool.is_tool_search, "{}", case.name);
        assert_eq!(hook.tool.target_files, case.tool.target_files, "{}", case.name);
        assert_eq!(hook.command(), case.command.as_deref(), "{}", case.name);

        for answered in case.replies {
            let response = Response {
                decision: answered.decision,
                reason: answered.reason,
                lines: answered.lines,
                text_keys: Vec::new(),
            };
            let reply = || Reply::to(&hook, &response, answered.shell_line.as_deref());
            let shown_reply = reply().shown_to_user(&hook, &response);
            let name = format!("{} {:?}", case.name, answered.decision);

            assert_eq!(read_out(&reply()), read_out(&answered.reply), "{name}");
            assert_eq!(read_out(&shown_reply), read_out(&answered.shown_reply), "{name}, also for the user");
        }
    }
}

/// The reply with what it prints read as JSON, as two programs may write the same in another way.
fn read_out(reply: &impl Serialize) -> Value {
    let mut reply = serde_json::to_value(reply).unwrap();

    if let Some(printed) = reply["stdout"].as_str() {
        reply["stdout"] = serde_json::from_str(printed).unwrap();
    }

    reply
}

#[test]
fn a_hook_that_is_about_no_tool_is_not_read() {
    let start = br#"{"hook_event_name": "SessionStart", "session_id": "session-1"}"#;

    assert!(Hook::read(Program::Claude, start, None, &HashMap::new()).is_none());
    assert!(Hook::read(Program::Claude, b"no json", None, &HashMap::new()).is_none());
}
