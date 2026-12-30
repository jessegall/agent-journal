//! A tool an agent wants to use, as the rules of the journal look at it.

use serde::Deserialize;
use serde_json::Value;

/// What the name of a tool of the journal starts with, in every program.
const JOURNAL_PREFIX: &str = "mcp__journal__";

/// The sort of a tool, by what it does.
#[derive(Clone, Copy, Debug, Deserialize, Eq, PartialEq)]
#[serde(rename_all = "snake_case")]
pub enum ToolType {
    /// It reads files.
    Read,
    /// It reads from the web.
    Web,
    /// It writes files.
    Write,
    /// It runs a shell command.
    Shell,
    /// It is a tool of the journal.
    Journal,
    /// It starts another agent.
    #[serde(rename = "subagent")]
    Agent,
    /// It loads a skill.
    Skill,
    /// Anything else.
    Other,
}

/// A tool with what it was given.
#[derive(Clone, Debug, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct ToolUse {
    /// Its name as the program calls it; none for a hook without one.
    pub name: Option<String>,
    /// Its sort.
    #[serde(rename = "type")]
    pub sort: ToolType,
    /// The files it changes, each from the folder of the project; none when only PHP can tell.
    #[serde(default)]
    pub target_files: Option<Vec<String>>,
    /// The folder the program stands in when it uses the tool; none when the program does not say it.
    #[serde(default)]
    pub folder: Option<String>,
    /// Whether it looks for other tools of the program.
    #[serde(default)]
    pub is_tool_search: bool,
    /// What it was given.
    #[serde(default)]
    pub input: Value,
}

impl ToolUse {
    /// The name of the tool of the journal without what it starts with; none for a tool of the program.
    pub fn journal_name(&self) -> Option<&str> {
        self.name.as_deref()?.strip_prefix(JOURNAL_PREFIX)
    }

    /// The name an agent reads: that of a tool of the journal without what it starts with.
    pub fn shown_name(&self) -> Option<&str> {
        self.journal_name().or(self.name.as_deref())
    }

    /// Whether it is a tool of the journal that was given the text, such as the id of a message it opens: alone, with its
    /// type before it, as in `task:01J...`, or in a list.
    pub fn is_journal_tool_with(&self, text: &str) -> bool {
        let is_text = |value: &Value| {
            value
                .as_str()
                .and_then(|given| given.strip_suffix(text))
                .is_some_and(|before| before.is_empty() || before.ends_with(':'))
        };
        let holds = |value: &Value| match value {
            Value::Array(items) => items.iter().any(is_text),
            one => is_text(one),
        };

        self.sort == ToolType::Journal
            && match &self.input {
                Value::Object(fields) => fields.values().any(holds),
                Value::Array(items) => items.iter().any(holds),
                _ => false,
            }
    }
}
