//! A hook around a tool, taken apart: which program sent it, for which tool, and what the tool was given.

use std::collections::HashMap;
use std::sync::LazyLock;

use serde::Deserialize;
use serde_json::{Map, Value};

use crate::tool::{ToolType, ToolUse};

/// What each program calls its tools, which PHP holds against its own list (tests/Drivers/JsonHookProtocolTest.php).
static PROGRAMS: LazyLock<HashMap<String, ProgramTools>> =
    LazyLock::new(|| serde_json::from_str(include_str!("../../../resources/hooks/tools.json")).unwrap_or_default());

/// The tools of one program.
#[derive(Debug, Deserialize)]
#[serde(rename_all = "camelCase")]
struct ProgramTools {
    types: HashMap<String, ToolType>,
    /// The field that names the file a tool changes. A tool that writes and is not here names its files in another way.
    file_fields: HashMap<String, String>,
    search_tool: Option<String>,
}

/// The program that sent a hook.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Program {
    /// Claude Code.
    Claude,
    /// Codex.
    Codex,
}

/// When a hook comes.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Event {
    /// Before a tool.
    ToolRequested,
    /// After a tool.
    ToolFinished,
}

/// A hook around a tool.
#[derive(Clone, Debug)]
pub struct Hook {
    /// The program that sent it.
    pub program: Program,
    /// When it comes.
    pub event: Event,
    /// The tool it is about.
    pub tool: ToolUse,
    /// All the program sent.
    pub payload: Map<String, Value>,
}

impl Program {
    /// The program with the name in the address of its hooks.
    pub fn named(name: &str) -> Option<Self> {
        match name {
            "claude" => Some(Self::Claude),
            "codex" => Some(Self::Codex),
            _ => None,
        }
    }

    fn name(self) -> &'static str {
        match self {
            Self::Claude => "claude",
            Self::Codex => "codex",
        }
    }
}

impl Event {
    fn named(name: &str) -> Option<Self> {
        match name {
            "PreToolUse" => Some(Self::ToolRequested),
            // Claude names a tool that failed apart; PHP reads in the payload that it did.
            "PostToolUse" | "PostToolUseFailure" => Some(Self::ToolFinished),
            _ => None,
        }
    }

    /// The name both programs give it.
    pub fn name(self) -> &'static str {
        match self {
            Self::ToolRequested => "PreToolUse",
            Self::ToolFinished => "PostToolUse",
        }
    }
}

impl Hook {
    /// The hook a program sent; none for one that is not about a tool, or that this program cannot read.
    ///
    /// The root is the folder of the project the run works in, when it has one. The types say which tools of the journal
    /// are of another sort, as the card of the agent names them.
    pub fn read(
        program: Program,
        body: &[u8],
        root: Option<&str>,
        journal_types: &HashMap<String, ToolType>,
    ) -> Option<Self> {
        let payload: Map<String, Value> = serde_json::from_slice(body).ok()?;
        let event = Event::named(payload.get("hook_event_name")?.as_str()?)?;
        let name = payload.get("tool_name").and_then(Value::as_str).map(str::to_owned);
        let input = payload.get("tool_input").cloned().unwrap_or_default();
        let tools = PROGRAMS.get(program.name())?;

        let folder = payload.get("cwd").and_then(Value::as_str).map(str::to_owned);

        let mut tool = ToolUse {
            name,
            sort: ToolType::Other,
            target_files: Some(Vec::new()),
            folder,
            is_tool_search: false,
            input,
        };

        tool.sort = tools.sort_of(&tool, journal_types);
        tool.is_tool_search = tool.name.is_some() && tool.name == tools.search_tool;
        tool.target_files = tools.files_of(&tool, &payload, root);

        Some(Self { program, event, tool, payload })
    }

    /// Whether an agent the program runs itself uses the tool.
    pub fn is_of_native(&self) -> bool {
        self.payload.get("agent_id").and_then(Value::as_str).is_some_and(|id| !id.is_empty())
    }

    /// The command of a tool that runs a shell line.
    pub fn command(&self) -> Option<&str> {
        if self.tool.sort != ToolType::Shell || self.tool.journal_name().is_some() {
            return None;
        }

        self.tool.input.get("command")?.as_str()
    }
}

impl ProgramTools {
    fn sort_of(&self, tool: &ToolUse, journal_types: &HashMap<String, ToolType>) -> ToolType {
        if let Some(name) = tool.journal_name() {
            return journal_types.get(name).copied().unwrap_or(ToolType::Journal);
        }

        tool.name.as_ref().and_then(|name| self.types.get(name)).copied().unwrap_or(ToolType::Other)
    }

    /// The files the tool changes; none when only PHP can tell.
    fn files_of(&self, tool: &ToolUse, payload: &Map<String, Value>, root: Option<&str>) -> Option<Vec<String>> {
        if tool.sort != ToolType::Write || tool.journal_name().is_some() {
            return Some(Vec::new());
        }

        let field = self.file_fields.get(tool.name.as_ref()?)?;
        let written = tool.input.get(field).and_then(Value::as_str);
        let folder = payload.get("cwd").and_then(Value::as_str);

        Some(written.map(|path| path_in(root.or(folder), &whole_path(path, folder))).into_iter().collect())
    }
}

/// The path of the file from the folder on; the whole path of one outside it.
fn path_in(folder: Option<&str>, file: &str) -> String {
    let folder = folder.map_or_else(|| "/".to_owned(), |folder| whole_path(folder, None));
    let inside = file.strip_prefix(folder.trim_end_matches('/')).and_then(|rest| rest.strip_prefix('/'));

    inside.unwrap_or(file).to_owned()
}

/// The whole path, without a step up or a dot in it.
fn whole_path(path: &str, folder: Option<&str>) -> String {
    let whole = match folder {
        Some(folder) if !path.starts_with('/') => format!("{folder}/{path}"),
        _ => path.to_owned(),
    };
    let mut folders = Vec::new();

    for part in whole.split('/') {
        match part {
            "" | "." => {}
            ".." => {
                folders.pop();
            }
            named => folders.push(named),
        }
    }

    format!("/{}", folders.join("/"))
}
