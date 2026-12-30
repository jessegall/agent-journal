//! The card of an agent: what it may do next, which PHP wrote down while the agent was thinking.

use std::cell::OnceCell;
use std::collections::HashMap;

use serde::{Deserialize, Deserializer, Serialize};

use crate::changes::{Changes, is_temporary};
use crate::hook::Event;
use crate::reach::{Reach, Unchecked};
use crate::refused_commands::{RefusedCommand, WRITE_IT_OUT, WrittenLine, written_commands};
use crate::shell_line::{LineAnswer, LineFault, RULES};
use crate::tool::{ToolType, ToolUse};

/// Where the name of the tool comes in a text.
const TOOL_NAME: &str = "<<tool>>";

/// Where the file outside the folders comes in a text.
const FILE: &str = "<<file>>";

/// Where the folder an agent stays in comes in a text.
const FOLDER: &str = "<<folder>>";

/// Where the paths outside that folder come in a text.
const PATHS: &str = "<<paths>>";

/// The refusal of a tool that asks for more work than is done for one tool.
const TOO_MUCH: &str = "This is more than the Journal checks in one call. Split it into shorter commands, or fewer \
    files in one patch.";

/// The most characters of a path in a refusal.
const MOST_PATH_CHARACTERS: usize = 200;

/// The rules for the next tool of a run, those of the top state first.
///
/// A value this program does not know makes the whole card unreadable, so PHP answers then.
#[derive(Debug, Default, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct Card {
    /// The run the rules hold for.
    pub run_id: String,
    frames: Vec<Frame>,
    /// The tools of the journal that are of another sort, such as one that writes a file.
    #[serde(default, deserialize_with = "map_or_empty_list")]
    pub journal_tool_types: HashMap<String, ToolType>,
    /// Whether the user sees the lines of a response too, in the terminal of the agent.
    #[serde(default)]
    pub shows_lines: bool,
    /// What stands above the refusals when there is more than one.
    #[serde(default)]
    refusals_title: String,
}

/// The rules of one state.
#[derive(Debug, Deserialize)]
struct Frame {
    rules: Vec<Rule>,
}

/// What one rule does with the tools it is about.
#[derive(Debug, Deserialize)]
struct Rule {
    #[serde(rename = "type")]
    effect: Effect,
    condition: Condition,
    text: Option<String>,
    key: Option<String>,
    /// Where the agent may go, for a rule that keeps it in its folder.
    #[serde(default)]
    reach: Option<Reach>,
    /// What the agent reads when its line is refused, for a rule about shell lines.
    #[serde(default, rename = "lineRefusals")]
    line_refusals: Option<LineRefusals>,
    #[serde(default, rename = "refusedCommands")]
    refused_commands: Vec<RefusedCommand>,
    /// The only commands a line may run, each as its program and first words.
    #[serde(default, rename = "allowedCommands")]
    allowed_commands: Vec<String>,
}

/// What the agent reads for each fault of a line; a fault without a text refuses nothing.
#[derive(Debug, Deserialize)]
#[serde(rename_all = "camelCase")]
struct LineRefusals {
    waits: Option<String>,
    belongs_in_process: Option<String>,
    ends_programs: Option<String>,
    reads_environment: Option<String>,
}

impl LineRefusals {
    fn text_of(&self, fault: LineFault) -> Option<&str> {
        let text = match fault {
            LineFault::Waits => &self.waits,
            LineFault::BelongsInProcess => &self.belongs_in_process,
            LineFault::EndsPrograms => &self.ends_programs,
            LineFault::ReadsEnvironment => &self.reads_environment,
        };

        text.as_deref()
    }
}

#[derive(Clone, Copy, Debug, Deserialize, Eq, PartialEq)]
#[serde(rename_all = "snake_case")]
enum Effect {
    Allow,
    Deny,
    Stop,
    Text,
    ShellLine,
    StaysInFolder,
    OnlyReads,
    FolderPending,
    RefusedCommands,
    AllowedCommands,
}

/// Which tools a rule is about. An empty list leaves its side open.
#[derive(Debug, Deserialize)]
#[serde(rename_all = "camelCase")]
struct Condition {
    origin: Origin,
    types: Vec<ToolType>,
    journal_tools: Vec<String>,
    except_journal_tools: Vec<String>,
    folders: Vec<String>,
    is_tool_search_left_out: bool,
    /// By each of these tools of the journal the field that leaves it out.
    #[serde(deserialize_with = "map_or_empty_list")]
    except_tools_given: HashMap<String, String>,
    /// What that field has to hold, such as the inbox a message goes to.
    given_values: Vec<String>,
    /// It holds only for a tool of the journal that is given one of these; none on a card of before this was there.
    #[serde(default)]
    only_given: Vec<String>,
}

#[derive(Clone, Copy, Debug, Deserialize)]
#[serde(rename_all = "snake_case")]
enum Origin {
    Anywhere,
    Journal,
    Driver,
}

/// Whether the tool goes on. A later one wins over an earlier one within a state.
#[derive(Clone, Copy, Debug, Default, Deserialize, Eq, Ord, PartialEq, PartialOrd, Serialize)]
#[serde(rename_all = "snake_case")]
pub enum Decision {
    /// Nothing decided, so the program goes on as it does by itself.
    #[default]
    Neutral,
    /// It goes on.
    Allow,
    /// It does not run.
    Deny,
    /// The whole turn stops.
    Stop,
}

/// What an agent gets back for a tool.
#[derive(Debug, Default, Eq, PartialEq)]
pub struct Response {
    /// Whether it goes on.
    pub decision: Decision,
    /// Why it does not.
    pub reason: Option<String>,
    /// The lines the agent reads with it.
    pub lines: Vec<String>,
    /// The keys of the texts among those lines, which their states let go of once the agent has them.
    pub text_keys: Vec<String>,
}

/// What the states say about the tool, gathered from the top state down.
#[derive(Default)]
struct Gathered {
    decision: Decision,
    refusals: Vec<String>,
    lines: Vec<String>,
    text_keys: Vec<String>,
}

/// What was found out about a tool before the rules decide.
#[derive(Clone, Copy, Debug, Default)]
pub struct Findings<'found> {
    /// What is known of its shell line; none for a line PHP has to look at.
    pub line: Option<&'found LineAnswer>,
    /// The paths outside its folder for which it is refused; none when that could not be told.
    pub refused_paths: Option<&'found [String]>,
    /// Why it cannot be told where it goes; none when that was told.
    pub unchecked: Option<Unchecked>,
}

/// What one state says about the tool.
#[derive(Default)]
struct FrameAnswer {
    decision: Decision,
    refusals: Vec<String>,
    stop: Option<String>,
}

impl Card {
    /// The response to the tool; none when a rule has incomplete data.
    ///
    /// Every state is asked. The topmost one that decides says whether the tool goes on, and a refusal brings those of
    /// the states below it along.
    ///
    pub fn response_to(&self, tool: &ToolUse, event: Event, findings: Findings<'_>) -> Option<Response> {
        let mut gathered = Gathered::default();
        let commands = OnceCell::new();

        for frame in &self.frames {
            let rules: Vec<&Rule> = frame.rules.iter().filter(|rule| rule.condition.holds_for(tool)).collect();

            if rules.iter().any(|rule| rule.condition.is_unsure_of(tool)) {
                return None;
            }

            let mut answer = FrameAnswer::default();

            for rule in rules {
                if matches!(rule.effect, Effect::RefusedCommands | Effect::AllowedCommands) {
                    if event == Event::ToolRequested {
                        rule.refuse_commands(tool, &commands, &mut answer);
                    }
                } else {
                    rule.apply(tool, event, findings, &mut answer, &mut gathered)?;
                }
            }

            gathered.add(answer);
        }

        Some(gathered.into_response(&self.refusals_title))
    }

    /// Where the agent may go with the tool; none for an agent that may go anywhere.
    pub fn reach_for(&self, tool: &ToolUse) -> Option<&Reach> {
        let rules = self.frames.iter().flat_map(|frame| &frame.rules);

        rules.filter(|rule| rule.condition.holds_for(tool)).find_map(|rule| rule.reach.as_ref())
    }
}

impl Gathered {
    /// Takes the answer of the next state down. Nothing counts below one that allowed the tool, and a stop stands alone.
    fn add(&mut self, answer: FrameAnswer) {
        if matches!(self.decision, Decision::Allow | Decision::Stop) {
            return;
        }

        if let Some(reason) = answer.stop {
            self.decision = Decision::Stop;
            self.refusals = vec![reason];

            return;
        }

        if self.decision == Decision::Neutral {
            self.decision = answer.decision;
        }

        for refusal in answer.refusals {
            if !self.refusals.contains(&refusal) {
                self.refusals.push(refusal);
            }
        }
    }

    fn into_response(self, title: &str) -> Response {
        Response {
            decision: self.decision,
            reason: joined(&self.refusals, title),
            lines: self.lines,
            text_keys: self.text_keys,
        }
    }
}

/// The refusals as one text: a single one as it is, and more as a numbered list below the title.
fn joined(refusals: &[String], title: &str) -> Option<String> {
    match refusals {
        [] => None,
        [only] => Some(only.clone()),
        several => {
            let list = several.iter().enumerate().map(|(place, text)| format!("{}. {text}", place + 1));

            Some(std::iter::once(title.to_owned()).chain(list).collect::<Vec<_>>().join("\n"))
        }
    }
}

impl Rule {
    /// Adds the refusal of each pattern that matches a command of the tool.
    fn refuse_commands(&self, tool: &ToolUse, commands: &OnceCell<WrittenLine>, answer: &mut FrameAnswer) {
        let is_line = match tool.journal_name() {
            Some(name) => name == "processes_start",
            None => tool.sort == ToolType::Shell,
        };

        if !is_line || (self.refused_commands.is_empty() && self.allowed_commands.is_empty()) {
            return;
        }

        let commands = commands.get_or_init(|| {
            RULES
                .as_ref()
                .zip(tool.input.get("command").and_then(serde_json::Value::as_str))
                .map_or_else(WrittenLine::default, |(rules, source)| written_commands(source, rules))
        });

        let mut refusals = commands.refusals(&self.refused_commands);

        if self.effect == Effect::AllowedCommands && !commands.keeps_to(&self.allowed_commands) {
            refusals.extend(self.text.clone());
        }

        for refusal in refusals {
            answer.decision = Decision::Deny;
            answer.refusals.push(refusal);
        }
    }

    /// Adds what the rule says to the answer of its state, and its text to the lines; none for a rule without the text
    /// it needs.
    fn apply(
        &self,
        tool: &ToolUse,
        event: Event,
        findings: Findings<'_>,
        answer: &mut FrameAnswer,
        gathered: &mut Gathered,
    ) -> Option<()> {
        match self.effect {
            Effect::RefusedCommands | Effect::AllowedCommands => {}
            Effect::ShellLine => {
                let refusal = findings.line?.fault.and_then(|fault| self.line_refusals.as_ref()?.text_of(fault));

                if let Some(text) = refusal {
                    answer.decision = Decision::Deny;
                    answer.refusals.push(text.to_owned());
                }
            }
            // Once it is done, where it went was decided before.
            Effect::StaysInFolder if event == Event::ToolFinished => {}
            Effect::StaysInFolder => {
                if let Some(unchecked) = findings.unchecked {
                    let why = match unchecked {
                        Unchecked::TooMuch => TOO_MUCH,
                        Unchecked::Unread => WRITE_IT_OUT,
                    };

                    answer.decision = Decision::Deny;
                    answer.refusals.push(why.to_owned());

                    return Some(());
                }

                let paths = findings.refused_paths?;

                if !paths.is_empty() {
                    let folder = self.reach.as_ref().map(|reach| reach.folder.as_str())?;
                    let shown: Vec<_> = paths.iter().map(|path| shortened(path)).collect();
                    let text = self.text_for(tool)?.replace(FOLDER, folder).replace(PATHS, &shown.join(", "));

                    answer.decision = Decision::Deny;
                    answer.refusals.push(text);
                }
            }
            Effect::OnlyReads => {
                let changes_files = match tool.sort {
                    ToolType::Write => writes_lasting_file(tool),
                    _ => findings.line?.changes == Changes::Some,
                };

                if changes_files {
                    answer.decision = Decision::Deny;
                    answer.refusals.push(self.text_for(tool)?);
                }
            }
            Effect::Text => {
                gathered.lines.push(self.text_for(tool)?);
                gathered.text_keys.extend(self.key.clone());
            }
            Effect::Allow => answer.decision = answer.decision.max(Decision::Allow),
            Effect::Deny => {
                answer.decision = Decision::Deny;
                answer.refusals.push(self.text_for(tool)?);
            }
            Effect::Stop => {
                let reason = self.text_for(tool)?;

                answer.stop.get_or_insert(reason);
            }
            Effect::FolderPending => {
                let only_reads = findings.line.is_some_and(|line| line.running.is_read_only);

                if event == Event::ToolRequested && !only_reads && !Reach::stays_in_current_folder(tool) {
                    answer.decision = Decision::Deny;
                    answer.refusals.push(self.text_for(tool)?);
                }
            }
        }

        Some(())
    }

    /// The text with the names of the tool and the file filled in.
    fn text_for(&self, tool: &ToolUse) -> Option<String> {
        let mut text = self.text.clone()?;

        if let Some(name) = tool.shown_name() {
            text = text.replace(TOOL_NAME, name);
        }

        if let Some(file) = self.condition.file_outside(tool) {
            text = text.replace(FILE, file);
        }

        Some(text)
    }
}

impl Condition {
    /// Whether the rule is about the tool.
    fn holds_for(&self, tool: &ToolUse) -> bool {
        self.origin.includes(tool)
            && (self.types.is_empty() || self.types.contains(&tool.sort))
            && (self.journal_tools.is_empty() || is_named_in(tool, &self.journal_tools))
            && !self.leaves_out(tool)
            && (self.only_given.is_empty() || self.only_given.iter().any(|id| tool.is_journal_tool_with(id)))
            && (self.folders.is_empty() || self.is_unsure_of(tool) || self.file_outside(tool).is_some())
    }

    /// Whether the rule looks at the files of the tool, and only PHP can tell which those are.
    fn is_unsure_of(&self, tool: &ToolUse) -> bool {
        !self.folders.is_empty() && tool.target_files.is_none()
    }

    fn leaves_out(&self, tool: &ToolUse) -> bool {
        let is_given = |field: &String| {
            let given = tool.input.get(field).and_then(serde_json::Value::as_str);

            given.is_some_and(|given| self.given_values.iter().any(|value| value == given))
        };

        (self.is_tool_search_left_out && tool.is_tool_search)
            || is_named_in(tool, &self.except_journal_tools)
            || tool.journal_name().and_then(|name| self.except_tools_given.get(name)).is_some_and(is_given)
    }

    /// The first file the tool changes that lies in none of the folders.
    fn file_outside<'tool>(&self, tool: &'tool ToolUse) -> Option<&'tool str> {
        let is_inside = |file: &str| {
            self.folders
                .iter()
                .any(|folder| file.strip_prefix(folder.as_str()).is_some_and(|rest| rest.starts_with('/')))
        };

        tool.target_files.iter().flatten().map(String::as_str).find(|file| !is_inside(file))
    }
}

impl Origin {
    fn includes(self, tool: &ToolUse) -> bool {
        match self {
            Self::Anywhere => true,
            Self::Journal => tool.journal_name().is_some(),
            Self::Driver => tool.journal_name().is_none(),
        }
    }
}

/// The path, a long one with its middle left out.
fn shortened(path: &str) -> String {
    let length = path.chars().count();

    if length <= MOST_PATH_CHARACTERS {
        return path.to_owned();
    }

    let start = path.chars().take(MOST_PATH_CHARACTERS / 2);
    let end = path.chars().skip(length - MOST_PATH_CHARACTERS / 2 + 1);

    start.chain(std::iter::once('…')).chain(end).collect()
}

/// Whether a tool that writes changes a file that stays; also when it does not say which.
fn writes_lasting_file(tool: &ToolUse) -> bool {
    let files = tool.target_files.as_deref().unwrap_or_default();

    files.is_empty() || !files.iter().all(|file| is_temporary(file))
}

fn is_named_in(tool: &ToolUse, names: &[String]) -> bool {
    tool.journal_name().is_some_and(|name| names.iter().any(|listed| listed == name))
}

/// A map, which PHP writes as an empty list when nothing is in it.
fn map_or_empty_list<'de, D, T>(deserializer: D) -> Result<HashMap<String, T>, D::Error>
where
    D: Deserializer<'de>,
    T: Deserialize<'de>,
{
    #[derive(Deserialize)]
    #[serde(untagged)]
    enum Written<T> {
        Map(HashMap<String, T>),
        Empty([(); 0]),
    }

    Ok(match Written::deserialize(deserializer)? {
        Written::Map(entries) => entries,
        Written::Empty(_) => HashMap::new(),
    })
}
