//! A shell line as PHP gets it: every part with its place in the line, and what it does.

use serde::Serialize;
use shell::{
    Actions, Argument, Dialect, HereDocument, Join, LearnedShapes, Outcome, Redirect, Rules, Segment,
    SegmentClassification, ShellLine, Span, Unresolved, Value, ValueType, Wrapping, shape_of,
};

use crate::changes::{Changes, RunsOn};
use crate::shell_line::TOKEN_TYPES;

/// How the journal looks for the secrets in a line.
const TOKENS: Wrapping<'_> = Wrapping { token_types: &TOKEN_TYPES, fills_tokens: true, marks_line: false };

/// How a command is read.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
pub struct WholeLine {
    /// The command as it was written.
    source: String,
    /// How far it could be read.
    outcome: &'static str,
    /// The commands in it, in order.
    segments: Vec<SegmentAnswer>,
    /// The redirects of its subshells and groups.
    compound_redirects: Vec<RedirectAnswer>,
    /// Everything it does.
    actions: Vec<&'static str>,
    /// Whether everything it does is known.
    is_known: bool,
    /// Whether it is proven that it leaves every file as it is; never for one that could not be read whole.
    is_read_only: bool,
    /// Whether it changes a file that stays; also for one that cannot be taken apart.
    changes_files: bool,
    /// The same for an agent in its own container, which may send its own program what it likes.
    changes_files_in_container: bool,
    /// Whether it is one command, with nothing around it.
    is_single_command: bool,
    /// Whether it holds a secret.
    has_tokens: bool,
    /// The secrets in it whose value the wrapper cannot fill in.
    unfilled_tokens: Vec<String>,
}

/// One command of the line.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct SegmentAnswer {
    span: SpanAnswer,
    /// The variables set before the program.
    assignments: Vec<ArgumentAnswer>,
    /// What it runs; none for one of only assignments or redirects.
    program: Option<ArgumentAnswer>,
    arguments: Vec<ArgumentAnswer>,
    redirects: Vec<RedirectAnswer>,
    /// How the command after it is joined to it.
    join: &'static str,
    /// The command without its values, under which agents say what it does; none without a program.
    shape: Option<String>,
    /// The command it runs behind its wrappers; none when that is only known once it runs.
    behind: Option<BehindAnswer>,
    does: EffectAnswer,
}

/// Where the command behind the wrappers of a segment stands.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct BehindAnswer {
    /// Its place among the program and the arguments after it.
    start: usize,
    is_in_container: bool,
}

/// What one command of the line does.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct EffectAnswer {
    actions: Vec<&'static str>,
    /// Why it is not known; empty for one that is.
    unresolved: Vec<&'static str>,
    /// The tools it is, such as a test runner.
    tools: Vec<String>,
    /// Whether it is proven that it leaves every file as it is.
    is_read_only: bool,
}

/// One word of a command.
#[derive(Serialize)]
struct ArgumentAnswer {
    span: SpanAnswer,
    /// What it is written with.
    values: Vec<ValueAnswer>,
}

/// One value of a word: plain text, a quoted part, a variable or a command of its own.
#[derive(Serialize)]
struct ValueAnswer {
    #[serde(rename = "type")]
    value_type: &'static str,
    span: SpanAnswer,
    /// The values inside a double quoted part.
    values: Vec<ValueAnswer>,
    /// The text it stands for; none for one that stands for no characters.
    text: Option<String>,
}

/// One redirect.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct RedirectAnswer {
    /// How it is written, such as `>>`.
    #[serde(rename = "type")]
    redirect_type: &'static str,
    descriptor: Option<i64>,
    target: ArgumentAnswer,
    span: SpanAnswer,
    here_document: Option<HereDocumentAnswer>,
}

/// The text a command gets from the line itself.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct HereDocumentAnswer {
    delimiter: String,
    is_quoted: bool,
    strips_tabs: bool,
    body: SpanAnswer,
    /// The text read as a word, for one whose variables are filled in.
    body_argument: Option<ArgumentAnswer>,
}

/// A place in the line, in bytes.
#[derive(Clone, Copy, Serialize)]
struct SpanAnswer {
    start: usize,
    end: usize,
}

impl WholeLine {
    /// How the command is read by these rules, and by what agents said.
    pub fn read(rules: &Rules, command: &str, dialect: Dialect, learned: &LearnedShapes) -> Self {
        let line = ShellLine::read(command, dialect);
        let does = learned.complete(&line, rules.classify(&line));

        let segments = line.segments.iter().zip(&does.segments);

        Self {
            source: line.source.to_owned(),
            outcome: outcome_name(line.outcome),
            segments: segments.map(|(segment, does)| SegmentAnswer::of(rules, segment, does)).collect(),
            compound_redirects: line.compound_redirects.iter().map(RedirectAnswer::of).collect(),
            actions: names_of(does.actions()),
            is_known: does.is_known(),
            is_read_only: rules.proves_reading(&line, &does, dialect),
            changes_files: Changes::of(rules, &line, &does, learned, RunsOn::Machine) == Changes::Some,
            changes_files_in_container: Changes::of(rules, &line, &does, learned, RunsOn::Container) == Changes::Some,
            is_single_command: ShellLine::is_single_command(line.source),
            has_tokens: TOKENS.has_tokens(&line),
            unfilled_tokens: TOKENS.unfilled_tokens_of(&line),
        }
    }
}

impl SegmentAnswer {
    fn of(rules: &Rules, segment: &Segment<'_>, does: &SegmentClassification<'_>) -> Self {
        let behind = rules.command_behind(segment);

        Self {
            span: segment.span.into(),
            assignments: ArgumentAnswer::all(&segment.assignments),
            program: segment.program.as_ref().map(ArgumentAnswer::of),
            arguments: ArgumentAnswer::all(&segment.arguments),
            redirects: segment.redirects.iter().map(RedirectAnswer::of).collect(),
            join: join_name(segment.join),
            shape: shape_in(segment),
            behind: behind.map(|found| BehindAnswer { start: found.start, is_in_container: found.is_in_container }),
            does: EffectAnswer::of(does),
        }
    }
}

impl EffectAnswer {
    fn of(does: &SegmentClassification<'_>) -> Self {
        Self {
            actions: names_of(does.actions),
            unresolved: does.unresolved.iter().copied().map(Unresolved::name).collect(),
            tools: does.tools.iter().map(|tool| (*tool).to_owned()).collect(),
            is_read_only: does.is_read_only(),
        }
    }
}

impl ArgumentAnswer {
    fn of(argument: &Argument<'_>) -> Self {
        Self { span: argument.span.into(), values: ValueAnswer::all(&argument.values) }
    }

    fn all(arguments: &[Argument<'_>]) -> Vec<Self> {
        arguments.iter().map(Self::of).collect()
    }
}

impl ValueAnswer {
    fn all(values: &[Value<'_>]) -> Vec<Self> {
        values.iter().map(Self::of).collect()
    }

    fn of(value: &Value<'_>) -> Self {
        Self {
            value_type: value_type_name(value.value_type),
            span: value.span.into(),
            values: Self::all(&value.values),
            text: value.text.as_deref().map(text_from),
        }
    }
}

impl RedirectAnswer {
    fn of(redirect: &Redirect<'_>) -> Self {
        Self {
            redirect_type: redirect.redirect_type.text(),
            descriptor: redirect.descriptor,
            target: ArgumentAnswer::of(&redirect.target),
            span: redirect.span.into(),
            here_document: redirect.here_document.as_ref().map(HereDocumentAnswer::of),
        }
    }
}

impl HereDocumentAnswer {
    fn of(document: &HereDocument<'_>) -> Self {
        Self {
            delimiter: text_from(&document.delimiter),
            is_quoted: document.is_quoted,
            strips_tabs: document.strips_tabs,
            body: document.body.into(),
            body_argument: document.body_argument.as_ref().map(ArgumentAnswer::of),
        }
    }
}

impl From<Span> for SpanAnswer {
    fn from(span: Span) -> Self {
        Self { start: span.start, end: span.end }
    }
}

/// The shape of the command under the name of its program without its folder; none for an empty name, or one that is
/// only known once it runs.
fn shape_in(segment: &Segment<'_>) -> Option<String> {
    let written = segment.program.as_ref()?.literal().filter(|text| !text.is_empty())?;
    let written = String::from_utf8_lossy(&written);
    let name = written.trim_end_matches('/').rsplit('/').next().unwrap_or(&written);

    Some(shape_of(segment, name))
}

fn text_from(bytes: &[u8]) -> String {
    String::from_utf8_lossy(bytes).into_owned()
}

/// The names of the actions, in their fixed order.
fn names_of(actions: Actions) -> Vec<&'static str> {
    actions.iter().map(|action| action.name()).collect()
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

/// The name of a sort of value in an answer.
const fn value_type_name(value_type: ValueType) -> &'static str {
    match value_type {
        ValueType::Literal => "literal",
        ValueType::Escape => "escape",
        ValueType::SingleQuoted => "single_quoted",
        ValueType::DoubleQuoted => "double_quoted",
        ValueType::Parameter => "parameter",
        ValueType::Arithmetic => "arithmetic",
        ValueType::CommandSubstitution => "command_substitution",
        ValueType::ProcessSubstitution => "process_substitution",
    }
}
