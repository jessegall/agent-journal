//! The card of an agent: what it may do next, which PHP wrote down while the agent was thinking.

use std::cell::OnceCell;
use std::collections::HashMap;

use serde::{Deserialize, Deserializer, Serialize};

use crate::changes::{Changes, RunsOn, is_temporary_on};
use crate::hook::Event;
use crate::places::folded;
use crate::reach::{MOST_PATCH_FILES, Reach, Unchecked, files_of};
use crate::refused_commands::{RefusedCommand, WRITE_IT_OUT, WrittenLine, written_commands};
use crate::shared::Shared;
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
    /// What a refusal says while PHP has yet to handle what could lift it; empty on a card of before this was there.
    #[serde(default)]
    catching_up: String,
    /// Whether the agent is held to talking; false on a card of before this was there.
    #[serde(default)]
    pub is_held: bool,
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
    /// For a refusal told as one with those of other rules; none on a card of before this was there.
    #[serde(default)]
    shared: Option<Shared>,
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
    /// Whether the agent works in its own container, for a rule about an agent that only reads.
    #[serde(default, rename = "isContained")]
    is_contained: bool,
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
    /// The field of the input the rule reads; a card without it looks at no input.
    #[serde(default)]
    input_field: Option<String>,
    #[serde(default)]
    input_prefix: Option<String>,
    #[serde(default)]
    input_values: Vec<String>,
    /// What a value that begins with the prefix also ends with.
    #[serde(default)]
    input_suffix: Option<String>,
    /// The full names of tools of a driver the rule is about.
    #[serde(default)]
    driver_tools: Vec<String>,
    /// The endings, such as .vue, of a path the tool writes, as names are compared.
    #[serde(default, deserialize_with = "folded_names")]
    path_endings: Vec<String>,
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

impl Card {
    /// The refusal that asks to try again, in place of one that waiting hooks of the agent may still lift.
    pub fn catching_up(&self) -> Option<Response> {
        let reason = Some(self.catching_up.clone()).filter(|text| !text.is_empty())?;

        Some(Response { decision: Decision::Deny, reason: Some(reason), ..Response::default() })
    }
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
    /// The keys of the refusals that are shown, which tell their states that the agent was told.
    pub refusal_keys: Vec<String>,
    /// Whether one of the refusals holds whatever PHP still has to handle.
    pub is_lasting: bool,
}

/// What the states say about the tool, gathered from the top state down.
#[derive(Default)]
struct Gathered {
    decision: Decision,
    refusals: Vec<Told>,
    lines: Vec<String>,
    text_keys: Vec<String>,
    refusal_keys: Vec<String>,
    is_lasting: bool,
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
    refusals: Vec<Refusal>,
    stop: Option<String>,
}

/// Why a tool is refused.
struct Refusal {
    told: Told,
    key: Option<String>,
    /// Whether nothing the agent did before can lift it: the line itself is at fault, or it breaks a fixed rule.
    is_lasting: bool,
}

/// The words of a refusal as they are shown.
struct Told {
    text: String,
    shared: Option<Shared>,
}

impl From<String> for Told {
    fn from(text: String) -> Self {
        Self { text, shared: None }
    }
}

impl FrameAnswer {
    fn refuse(&mut self, text: String, key: Option<String>, is_lasting: bool) {
        self.refuse_shared(text, key, is_lasting, None);
    }

    fn refuse_shared(&mut self, text: String, key: Option<String>, is_lasting: bool, shared: Option<Shared>) {
        self.decision = Decision::Deny;
        self.refusals.push(Refusal { told: Told { text, shared }, key, is_lasting });
    }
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

    /// The card without the refusals a trigger made, which may never hold reading or answering.
    pub fn without_triggers(mut self) -> Self {
        for frame in &mut self.frames {
            frame.rules.retain(|rule| !(rule.effect == Effect::Deny && rule.key.is_some()));

            for rule in &mut frame.rules {
                rule.refused_commands.retain(|command| !command.is_keyed());
            }
        }

        self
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
            self.refusals = vec![reason.into()];
            self.refusal_keys.clear();
            self.is_lasting = false;

            return;
        }

        if self.decision == Decision::Neutral {
            self.decision = answer.decision;
        }

        for refusal in answer.refusals {
            self.is_lasting |= refusal.is_lasting || refusal.key.is_some();

            if let Some(key) = refusal.key
                && !self.refusal_keys.contains(&key)
            {
                self.refusal_keys.push(key);
            }

            self.tell(refusal.told);
        }
    }

    /// Adds the words once; those of one shared refusal are told as one, where the first of them stands.
    fn tell(&mut self, told: Told) {
        if let Some(shared) = &told.shared {
            let same =
                self.refusals.iter_mut().find(|kept| kept.shared.as_ref().is_some_and(|kept| kept.is_of(shared)));

            if let Some(kept) = same
                && let Some(known) = &mut kept.shared
            {
                known.add(shared);
                kept.text = known.told();

                return;
            }
        }

        if !self.refusals.iter().any(|kept| kept.text == told.text) {
            self.refusals.push(told);
        }
    }

    fn into_response(self, title: &str) -> Response {
        Response {
            decision: self.decision,
            reason: joined(&self.refusals, title),
            lines: self.lines,
            text_keys: self.text_keys,
            refusal_keys: self.refusal_keys,
            is_lasting: self.is_lasting,
        }
    }
}

/// The refusals as one text: a single one as it is, and more as a numbered list below the title.
fn joined(refusals: &[Told], title: &str) -> Option<String> {
    match refusals {
        [] => None,
        [only] => Some(only.text.clone()),
        several => {
            let list = several.iter().enumerate().map(|(place, told)| format!("{}. {}", place + 1, told.text));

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

        for refused in commands.refusals(&self.refused_commands) {
            answer.refuse_shared(refused.text, refused.key, false, refused.shared);
        }

        if self.effect == Effect::AllowedCommands
            && !commands.keeps_to(&self.allowed_commands)
            && let Some(text) = &self.text
        {
            answer.refuse(text.clone(), None, false);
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
                    answer.refuse(text.to_owned(), None, true);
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

                    answer.refuse(why.to_owned(), None, true);

                    return Some(());
                }

                let paths = findings.refused_paths?;

                if !paths.is_empty() {
                    let folder = self.reach.as_ref().map(|reach| reach.folder.as_str())?;
                    let shown: Vec<_> = paths.iter().map(|path| shortened(path)).collect();
                    let text = self.text_for(tool)?.replace(FOLDER, folder).replace(PATHS, &shown.join(", "));

                    answer.refuse(text, None, false);
                }
            }
            Effect::OnlyReads => {
                let changes_files = match tool.sort {
                    ToolType::Write => writes_lasting_file(tool, self.runs_on()),
                    _ => findings.line?.changes_on(self.runs_on()) == Changes::Some,
                };

                if changes_files {
                    answer.refuse(self.text_for(tool)?, None, true);
                }
            }
            Effect::Text => {
                gathered.lines.push(self.text_for(tool)?);
                gathered.text_keys.extend(self.key.clone());
            }
            Effect::Allow => answer.decision = answer.decision.max(Decision::Allow),
            Effect::Deny => answer.refuse_shared(self.text_for(tool)?, self.key.clone(), false, self.shared_for(tool)),
            Effect::Stop => {
                let reason = self.text_for(tool)?;

                answer.stop.get_or_insert(reason);
            }
            Effect::FolderPending => {
                let only_reads = findings.line.is_some_and(|line| line.running.is_read_only);

                if event == Event::ToolRequested && !only_reads && !Reach::stays_in_current_folder(tool) {
                    answer.refuse(self.text_for(tool)?, None, false);
                }
            }
        }

        Some(())
    }

    /// Where the agent the rule is about runs.
    const fn runs_on(&self) -> RunsOn {
        if self.is_contained { RunsOn::Container } else { RunsOn::Machine }
    }

    /// The shared refusal with the name of the tool filled in.
    fn shared_for(&self, tool: &ToolUse) -> Option<Shared> {
        let shared = self.shared.clone()?;

        Some(match tool.shown_name() {
            Some(name) => shared.naming(TOOL_NAME, name),
            None => shared,
        })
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
            && (self.driver_tools.is_empty() || self.is_driver_tool(tool))
            && self.accepts_input(tool)
            && !self.leaves_out(tool)
            && (self.only_given.is_empty() || self.only_given.iter().any(|id| tool.is_journal_tool_with(id)))
            && (self.folders.is_empty() || self.is_unsure_of(tool) || self.file_outside(tool).is_some())
            && (self.path_endings.is_empty() || self.is_unsure_of(tool) || self.writes_ending(tool))
    }

    /// Whether the rule looks at the files of the tool, and it cannot be told here which those are.
    fn is_unsure_of(&self, tool: &ToolUse) -> bool {
        (!self.folders.is_empty() && tool.target_files.is_none())
            || (!self.path_endings.is_empty() && written_paths(tool).is_none())
    }

    fn is_driver_tool(&self, tool: &ToolUse) -> bool {
        let is_listed = |name: &str| self.driver_tools.iter().any(|listed| listed == name);

        tool.journal_name().is_none() && tool.name.as_deref().is_some_and(is_listed)
    }

    /// Whether the field of the input begins with the prefix, and ends with the suffix if there is one, or is one of
    /// the values.
    fn accepts_input(&self, tool: &ToolUse) -> bool {
        let Some(field) = &self.input_field else {
            return self.input_prefix.is_none() && self.input_values.is_empty();
        };
        let Some(value) = tool.input.get(field).and_then(serde_json::Value::as_str) else {
            return false;
        };
        let begins = self.input_prefix.as_deref().is_some_and(|start| !start.is_empty() && value.starts_with(start));
        let ends = self.input_suffix.as_deref().is_none_or(|end| value.ends_with(end));

        (begins && ends) || self.input_values.iter().any(|listed| listed == value)
    }

    /// Whether the tool writes a file whose name has one of the endings, in any capitals.
    fn writes_ending(&self, tool: &ToolUse) -> bool {
        let ends = |path: &str| {
            let name = folded(path.rsplit('/').next().unwrap_or_default());

            self.path_endings.iter().any(|ending| !ending.is_empty() && name.ends_with(ending.as_str()))
        };

        written_paths(tool).unwrap_or_default().into_iter().any(ends)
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
fn writes_lasting_file(tool: &ToolUse, runs_on: RunsOn) -> bool {
    let files = tool.target_files.as_deref().unwrap_or_default();

    files.is_empty() || !files.iter().all(|file| is_temporary_on(file, runs_on))
}

/// The paths a tool writes, those of a patch included; none when it writes and does not say which.
fn written_paths(tool: &ToolUse) -> Option<Vec<&str>> {
    if tool.sort != ToolType::Write || tool.journal_name().is_some() {
        return Some(Vec::new());
    }

    if let Some(files) = &tool.target_files {
        return Some(files.iter().map(String::as_str).collect());
    }

    let patched = files_of(tool);

    // A patch of more files than one call may change is not told here.
    (!patched.is_empty() && patched.len() <= MOST_PATCH_FILES).then_some(patched)
}

fn is_named_in(tool: &ToolUse, names: &[String]) -> bool {
    tool.journal_name().is_some_and(|name| names.iter().any(|listed| listed == name))
}

/// Names as they are compared, made so once when the card is read.
fn folded_names<'de, D: Deserializer<'de>>(deserializer: D) -> Result<Vec<String>, D::Error> {
    Ok(Vec::<String>::deserialize(deserializer)?.iter().map(|name| folded(name)).collect())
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

#[cfg(test)]
mod tests {
    #![allow(clippy::unwrap_used)]

    use std::cell::Cell;

    use serde_json::json;

    use super::*;
    use crate::refused_commands::READS;

    #[test]
    fn an_ending_counts_in_any_capitals_and_commands_share_one_refusal() {
        let condition = |endings: &[&str]| {
            json!({
                "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [], "folders": [],
                "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [], "pathEndings": endings,
            })
        };
        let shared =
            |item: &str| json!({ "text": "Read: <<items>><<reasons>>.", "items": [item], "reasons": ["first"] });
        let command = |program: &str| json!({ "program": program, "words": [], "reason": program, "key": program, "shared": shared(program) });
        let rules = json!([
            { "type": "refused_commands", "condition": condition(&[]), "refusedCommands": [command("git"), command("gh")] },
        ]);
        let written = json!([{ "type": "deny", "condition": condition(&[".VUE"]), "text": "No.", "key": null }]);
        let card = |rules| -> Card {
            serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": rules }] })).unwrap()
        };
        let answer = |card: &Card, tool| {
            let tool = serde_json::from_value(tool).unwrap();

            card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap()
        };
        let line = json!({ "name": "Bash", "type": "shell", "input": { "command": "git push && gh pr" } });
        let file = json!({ "name": "Write", "type": "write", "targetFiles": ["/work/app/Page.vue"] });

        let refused = answer(&card(rules), line);

        assert_eq!(refused.reason.as_deref(), Some("Read: git, gh (first)."));
        assert_eq!(refused.refusal_keys, ["git", "gh"]);
        assert_eq!(answer(&card(written), file).decision, Decision::Deny);
    }

    #[test]
    fn a_field_with_a_prefix_and_a_suffix_has_to_have_both() {
        let condition = json!({
            "origin": "journal", "types": [], "journalTools": ["integration_actions_call"], "exceptJournalTools": [],
            "folders": [], "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
            "inputField": "action", "inputPrefix": "acct/", "inputSuffix": "/send",
        });
        let rules = json!([{ "type": "deny", "condition": condition, "text": "No.", "key": null }]);
        let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": [{ "rules": rules }] })).unwrap();
        let answer = |action: &str| {
            let name = "mcp__journal__integration_actions_call";
            let tool = json!({ "name": name, "type": "journal", "input": { "action": action } });
            let tool = serde_json::from_value(tool).unwrap();

            card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap().decision
        };

        assert_eq!(answer("acct/3/send"), Decision::Deny);
        assert_eq!(answer("acct/3/read"), Decision::Neutral);
        assert_eq!(answer("other/3/send"), Decision::Neutral);
    }

    #[test]
    fn many_rules_read_the_line_once() {
        let condition = json!({
            "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [], "folders": [],
            "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
        });
        let command = |program| json!({ "program": program, "words": [], "reason": program });
        let rule = |program| json!({ "type": "refused_commands", "condition": condition, "refusedCommands": [command(program)] });
        let frames = json!([{ "rules": [rule("git"), rule("gh")] }, { "rules": [rule("make")] }]);
        let card: Card = serde_json::from_value(json!({ "runId": "run-1", "frames": frames })).unwrap();
        let tool = json!({ "name": "Bash", "type": "shell", "input": { "command": "git push && gh pr && make" } });
        let tool = serde_json::from_value(tool).unwrap();

        let reads = READS.sync_scope(Cell::new(0), || {
            card.response_to(&tool, Event::ToolRequested, Findings::default()).unwrap();

            READS.with(Cell::get)
        });

        assert_eq!(reads, 1);
    }
}
