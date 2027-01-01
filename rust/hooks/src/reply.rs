//! What the hook script of a program gets back: what it prints, and the code it ends with.

use serde::Serialize;
use serde_json::{Map, Value, json};

use crate::card::{Decision, Response};
use crate::hook::{Event, Hook, Program};

/// The code that has a program refuse a tool and show the agent why.
const REFUSED: u8 = 2;

/// How long a shell line of Claude may run before it goes on in the background, in milliseconds.
const FOREGROUND_MILLISECONDS: u32 = 30_000;

/// What the hook script prints and ends with.
#[derive(Debug, Default, Eq, PartialEq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Reply {
    #[serde(skip_serializing_if = "Option::is_none")]
    stdout: Option<String>,
    #[serde(skip_serializing_if = "Option::is_none")]
    stderr: Option<String>,
    exit_code: u8,
    #[serde(skip_serializing_if = "std::ops::Not::not")]
    held: bool,
    /// The files the tool may change, which the script keeps as they are now and compares afterwards.
    #[serde(skip_serializing_if = "Vec::is_empty")]
    follows: Vec<String>,
}

impl Reply {
    /// The reply to the hook, with the line a shell tool runs in place of the one it was given.
    pub fn to(hook: &Hook, response: &Response, shell_line: Option<&str>) -> Self {
        let reason = response.reason.as_deref().unwrap_or_default();
        let is_request = hook.event == Event::ToolRequested;

        match response.decision {
            // Codex has no way to end a turn before a tool, so it only refuses that tool.
            Decision::Stop if !(hook.program == Program::Codex && is_request) => {
                Self::printing(&stop_of(hook.program, is_request, reason))
            }
            Decision::Stop | Decision::Deny => {
                Self { stderr: Some(reason.to_owned()), exit_code: REFUSED, ..Self::default() }
            }
            Decision::Allow | Decision::Neutral => output_of(hook, response, shell_line)
                .map_or_else(Self::default, |output| Self::printing(&json!({ "hookSpecificOutput": output }))),
        }
    }

    /// The same reply, marked when it refuses a tool of an agent held to talking: a panic never drops that one.
    pub fn marked_held(self, hook: &Hook, is_held: bool) -> Self {
        let held = is_held && hook.event == Event::ToolRequested && self.exit_code == REFUSED;

        Self { held, ..self }
    }

    /// The same reply with its lines also for the user, in the terminal of the agent. Only Claude has a way to show them.
    pub fn shown_to_user(self, hook: &Hook, response: &Response) -> Self {
        let is_let_through = matches!(response.decision, Decision::Allow | Decision::Neutral);

        if hook.program != Program::Claude || !is_let_through || response.lines.is_empty() {
            return self;
        }

        match self.stdout.as_deref().map(serde_json::from_str::<Value>) {
            Some(Ok(Value::Object(mut output))) => {
                output.insert("systemMessage".to_owned(), response.lines.join("\n").into());

                Self { stdout: Some(Value::Object(output).to_string()), ..self }
            }
            _ => self,
        }
    }

    /// The same reply for a tool that may change these files.
    pub fn following(self, follows: Vec<String>) -> Self {
        Self { follows, ..self }
    }

    /// The paths in a silent success, one per line. Other replies use JSON.
    pub(crate) fn file_lines(&self) -> Option<String> {
        let is_silent = self.exit_code == 0 && self.stdout.is_none() && self.stderr.is_none();
        let has_paths = !self.follows.is_empty()
            && self.follows.iter().all(|path| path.starts_with('/') && !path.contains(['\n', '\r', '\0']));

        (is_silent && has_paths).then(|| format!("journal-hook-files\n{}\n", self.follows.join("\n")))
    }

    fn printing(value: &Value) -> Self {
        Self { stdout: Some(value.to_string()), ..Self::default() }
    }
}

fn stop_of(program: Program, is_request: bool, reason: &str) -> Value {
    if program == Program::Codex || !is_request {
        return json!({ "continue": false, "stopReason": reason });
    }

    json!({
        "continue": false,
        "stopReason": reason,
        "hookSpecificOutput": {
            "hookEventName": Event::ToolRequested.name(),
            "permissionDecision": "deny",
            "permissionDecisionReason": reason,
        },
    })
}

/// What goes along with a tool that goes on; none when that is nothing.
fn output_of(hook: &Hook, response: &Response, shell_line: Option<&str>) -> Option<Map<String, Value>> {
    let rewrite = shell_line.filter(|_| hook.program == Program::Claude && hook.event == Event::ToolRequested);

    if rewrite.is_none() && response.lines.is_empty() {
        return None;
    }

    let mut output = Map::new();

    output.insert("hookEventName".to_owned(), hook.event.name().into());

    if let Some(line) = rewrite {
        output.insert("permissionDecision".to_owned(), "allow".into());
        output.insert("updatedInput".to_owned(), rewritten_input(hook, line));
    }

    if !response.lines.is_empty() {
        output.insert("additionalContext".to_owned(), response.lines.join("\n").into());
    }

    Some(output)
}

/// What the shell tool was given, with the line in place of its command.
fn rewritten_input(hook: &Hook, line: &str) -> Value {
    let mut input = hook.tool.input.as_object().cloned().unwrap_or_default();
    let is_in_background = input.get("run_in_background") == Some(&Value::Bool(true));

    input.insert("command".to_owned(), line.into());

    if !hook.is_of_native() && !is_in_background {
        input.insert("timeout".to_owned(), FOREGROUND_MILLISECONDS.into());
    }

    Value::Object(input)
}

#[cfg(test)]
mod tests {
    use super::Reply;

    #[test]
    fn a_silent_reply_lists_absolute_paths_one_per_line() {
        let reply = Reply::default().following(vec!["/work/notes with spaces".into(), "/work/other".into()]);

        assert_eq!(reply.file_lines().as_deref(), Some("journal-hook-files\n/work/notes with spaces\n/work/other\n"));
    }

    #[test]
    fn a_reply_with_words_or_a_path_that_cannot_be_a_line_keeps_its_json_format() {
        let named = Reply::default().following(vec!["/work/file".into()]);
        let context = Reply { stdout: Some("context".into()), ..named };
        let split = Reply::default().following(vec!["/work/line\nbreak".into()]);

        assert!(context.file_lines().is_none());
        assert!(split.file_lines().is_none());
    }
}
