//! The question how a shell command is read: its parts, what each of them does and how it looks in the wrapper.

use std::collections::HashMap;
use std::sync::LazyLock;
use std::time::Instant;

use laravel::OrAbort;
use laravel::http::{Json, Request};
use serde::{Deserialize, Serialize};
use shell::{
    Action, Actions, Argument, Dialect, Join, LearnedShapes, Outcome, Rules, Segment, SegmentClassification, ShellLine,
    Unresolved, Wrapping, shape_of,
};

/// The rules the journal ships for the programs it knows, which PHP reads from the same file.
static RULES: LazyLock<Option<Rules>> =
    LazyLock::new(|| Rules::from_json(include_str!("../../../resources/shell/classification-rules.json")).ok());

/// The sort of token whose value the wrapper fills in as a command runs.
const TOKEN_TYPES: [&str; 1] = ["secret"];

/// A command to read.
#[derive(Deserialize)]
#[serde(rename_all = "camelCase", deny_unknown_fields)]
struct Question {
    /// The command as it was written.
    command: String,
    /// The shell it is written for.
    #[serde(default)]
    dialect: DialectName,
    /// What agents said about commands the rules do not know, by the shape of the command.
    #[serde(default)]
    learned: HashMap<String, Vec<String>>,
    /// Whether the wrapper fills in the value of a secret.
    #[serde(default)]
    fills_secrets: bool,
    /// Whether a line that starts programs without the wrapper gets an id for all of it.
    #[serde(default)]
    marks_line: bool,
}

/// The name of a shell in a question.
#[derive(Clone, Copy, Default, Deserialize)]
#[serde(rename_all = "snake_case")]
enum DialectName {
    #[default]
    Bash,
    Zsh,
    Sh,
}

/// How a command is read.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Answer {
    /// How far it could be read.
    outcome: &'static str,
    /// The commands in it, in order.
    segments: Vec<ReadSegment>,
    /// Everything it does.
    actions: Vec<&'static str>,
    /// Whether everything it does is known.
    is_known: bool,
    /// Whether it is proven that it leaves every file as it is.
    is_read_only: bool,
    /// The command as it runs, with the number of each wrapped part where its id comes.
    wrapped: String,
    /// How long the reading took.
    microseconds: u128,
}

/// One command of the line.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct ReadSegment {
    /// Where it starts and ends in the line, in bytes.
    start: usize,
    end: usize,
    /// The program it runs; none when that is an empty text or only known once it runs, or when it runs none.
    program: Option<String>,
    /// Its arguments, each as the program gets it, or as it was written when that is only known once it runs.
    arguments: Vec<String>,
    /// The places of the arguments that are only known once it runs.
    dynamic_arguments: Vec<usize>,
    /// How the command after it is joined to it.
    join: &'static str,
    /// The command without its values, under which agents say what it does; none without a program.
    shape: Option<String>,
    /// What it does.
    does: Effect,
}

/// What one command of the line does.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct Effect {
    /// Its actions.
    actions: Vec<&'static str>,
    /// Why it is not known; empty for one that is.
    unresolved: Vec<&'static str>,
    /// The tools it is, such as a test runner.
    tools: Vec<String>,
    /// Whether it is proven that it leaves every file as it is.
    is_read_only: bool,
}

/// Reads the command in the request.
///
/// The body is taken as it came: the framework takes the spaces off both ends of every value it reads itself.
pub async fn read(request: Request) -> laravel::Result<Json<Answer>> {
    let body = request.content().or_abort(400)?;
    let question: Question = serde_json::from_slice(body).ok().or_abort(422)?;
    let rules = RULES.as_ref().or_abort(500)?;

    Ok(Json(question.answer(rules)))
}

impl Question {
    /// How the command is read by these rules, and by what agents said.
    fn answer(&self, rules: &Rules) -> Answer {
        let started = Instant::now();
        let line = ShellLine::read(&self.command, self.dialect.into());
        let does = self.learned_shapes().complete(&line, rules.classify(&line));
        let segments = line.segments.iter().zip(&does.segments);

        Answer {
            outcome: outcome_name(line.outcome),
            segments: segments.map(|(segment, does)| ReadSegment::of(&line, segment, does)).collect(),
            actions: names_of(does.actions()),
            is_known: does.is_known(),
            is_read_only: does.is_read_only(),
            wrapped: self.wrap(&line),
            microseconds: started.elapsed().as_micros(),
        }
    }

    /// The actions agents gave; an action this program does not know is left out.
    fn learned_shapes(&self) -> LearnedShapes {
        let shapes = self.learned.iter().map(|(shape, actions)| {
            let known: Actions = actions.iter().filter_map(|name| Action::named(name)).collect();

            (shape.clone(), known)
        });

        shapes.collect()
    }

    /// The line as it runs, with `<1>` in the place of the id of its first wrapped command, and so on.
    fn wrap(&self, line: &ShellLine<'_>) -> String {
        let wrapping =
            Wrapping { token_types: &TOKEN_TYPES, fills_tokens: self.fills_secrets, marks_line: self.marks_line };
        let mut numbers = 1..;

        wrapping.wrap(line, || format!("<{}>", numbers.next().unwrap_or_default())).source
    }
}

impl ReadSegment {
    /// The segment of the line with what it does.
    fn of(line: &ShellLine<'_>, segment: &Segment<'_>, does: &SegmentClassification<'_>) -> Self {
        let program = segment.program.as_ref().and_then(literal_of).filter(|written| !written.is_empty());
        let dynamic = segment.arguments.iter().enumerate().filter(|(_, argument)| argument.literal().is_none());

        Self {
            start: segment.span.start,
            end: segment.span.end,
            shape: program.as_deref().map(|written| shape_of(segment, name_in(written))),
            program,
            arguments: segment.arguments.iter().map(|argument| text_of(line, argument)).collect(),
            dynamic_arguments: dynamic.map(|(place, _)| place).collect(),
            join: join_name(segment.join),
            does: Effect::of(does),
        }
    }
}

impl Effect {
    /// The names of what the command does.
    fn of(does: &SegmentClassification<'_>) -> Self {
        Self {
            actions: names_of(does.actions),
            unresolved: does.unresolved.iter().copied().map(Unresolved::name).collect(),
            tools: does.tools.iter().map(|tool| (*tool).to_owned()).collect(),
            is_read_only: does.is_read_only(),
        }
    }
}

impl From<DialectName> for Dialect {
    fn from(name: DialectName) -> Self {
        match name {
            DialectName::Bash => Self::Bash,
            DialectName::Zsh => Self::Zsh,
            DialectName::Sh => Self::Sh,
        }
    }
}

/// The text the argument stands for; none when it is only known once the command runs.
fn literal_of(argument: &Argument<'_>) -> Option<String> {
    argument.literal().map(|text| String::from_utf8_lossy(&text).into_owned())
}

/// The text the program gets for the argument, or the one in the line when that is only known once it runs.
fn text_of(line: &ShellLine<'_>, argument: &Argument<'_>) -> String {
    let written = || String::from_utf8_lossy(argument.span.slice(line.source.as_bytes())).into_owned();

    literal_of(argument).unwrap_or_else(written)
}

/// The name of the program in a path to it.
fn name_in(program: &str) -> &str {
    program.trim_end_matches('/').rsplit('/').next().unwrap_or(program)
}

/// The names of the actions, in their fixed order.
fn names_of(actions: Actions) -> Vec<&'static str> {
    actions.iter().map(Action::name).collect()
}

/// The name of the outcome in an answer.
const fn outcome_name(outcome: Outcome) -> &'static str {
    match outcome {
        Outcome::Complete => "complete",
        Outcome::Unsupported => "unsupported",
        Outcome::Invalid => "invalid",
        Outcome::LimitExceeded => "limit_exceeded",
    }
}

/// The name of the join in an answer.
const fn join_name(join: Join) -> &'static str {
    match join {
        Join::And => "and",
        Join::Or => "or",
        Join::Pipe => "pipe",
        Join::PipeWithErrors => "pipe_with_errors",
        Join::Sequence => "sequence",
        Join::Background => "background",
        Join::End => "end",
    }
}
