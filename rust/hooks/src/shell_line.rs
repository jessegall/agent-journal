//! A shell line an agent wants to run: what speaks against it, and how it runs inside the wrapper.
//!
//! Only a line that is wholly understood is answered here. PHP looks at every other one.

use std::sync::{Arc, LazyLock, PoisonError, RwLock};
use std::time::{Duration, Instant};

use laravel::{db, str};
use shell::{Action, Actions, Dialect, LearnedShapes, LineClassification, Rules, ShellLine, WrappedSegment, Wrapping};

use crate::changes::{Changes, named_files};
use crate::databases::SHELL;
use crate::endings::ends_unnamed_programs;
use crate::lint::is_file_lint;
use crate::pauses::waits_too_long;
use crate::run_text::run_text_of;

/// The rules the journal ships for the programs it knows, which PHP reads from the same file.
pub static RULES: LazyLock<Option<Rules>> =
    LazyLock::new(|| Rules::from_json(include_str!("../../../resources/shell/classification-rules.json")).ok());

/// The sort of token whose value the wrapper fills in as a command runs.
pub const TOKEN_TYPES: [&str; 1] = ["secret"];

/// How long what agents taught about commands is used before it is read again.
const KEPT: Duration = Duration::from_secs(5);

/// What agents taught, with when it was read.
static LEARNED: RwLock<Option<(Instant, Arc<LearnedShapes>)>> = RwLock::new(None);

/// What is known of a line before it runs.
#[derive(Debug, Default)]
pub struct LineAnswer {
    /// What speaks against it; none when nothing does.
    pub fault: Option<LineFault>,
    /// What it does to the files that stay.
    pub changes: Changes,
    /// How it runs when no rule refuses it.
    pub running: RunningLine,
}

/// What can speak against a line, the first that holds.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum LineFault {
    /// It waits longer than a line may.
    Waits,
    /// It runs a test, a check or a build, which belongs in a process.
    BelongsInProcess,
    /// It ends programs nobody named one by one.
    EndsPrograms,
}

/// A line that runs.
#[derive(Debug, Default)]
pub struct RunningLine {
    /// The line in place of the one that was written; none when it runs as it is.
    pub source: Option<String>,
    /// Its parts that run in the wrapper.
    pub segments: Vec<WrappedSegment>,
    /// Whether it is proven that it leaves every file as it is.
    pub is_read_only: bool,
    /// The files it names as what it changes, for a program that does not say itself what a line changed.
    pub follows: Vec<String>,
}

/// How the program of an agent runs its lines.
#[derive(Clone, Copy, Debug)]
pub struct Running<'folder> {
    /// Whether it takes a line in place of the one that was written.
    pub takes_rewritten_lines: bool,
    /// Whether its agent may do everything, so a line that starts programs outside the wrapper gets an id as a whole.
    pub is_unrestricted: bool,
    /// The folder its lines run in; none for a program that says itself which files a line changed.
    pub follows_in: Option<&'folder str>,
}

/// What becomes of the line; none when PHP has to look at it.
pub fn answer_to(command: &str, learned: &LearnedShapes, running: Running<'_>) -> Option<LineAnswer> {
    let rules = RULES.as_ref()?;
    let line = ShellLine::read(command, Dialect::Bash);
    let wrapping = Wrapping { token_types: &TOKEN_TYPES, fills_tokens: true, marks_line: running.is_unrestricted };

    if wrapping.has_tokens(&line) {
        return None;
    }

    // A command nobody knows yet runs; its agent is asked afterwards what it does.
    let does = learned.complete(&line, rules.classify(&line));

    let is_read_only = rules.proves_reading(&line, &does, Dialect::Bash);
    let changes = Changes::of(rules, &line, &does, learned);
    let follows = running
        .follows_in
        .filter(|_| changes != Changes::None)
        .map_or_else(Vec::new, |folder| named_files(&line, &does, folder));
    let mut answer = RunningLine { is_read_only, follows, ..RunningLine::default() };

    if running.takes_rewritten_lines {
        let wrapped = wrapping.wrap(&line, || str::ulid().to_string());

        if !wrapped.segments.is_empty() {
            answer.source = Some(wrapped.source);
            answer.segments = wrapped.segments;
        }
    }

    let fault = fault_of(rules, &line, &does);

    Some(LineAnswer { fault, changes, running: answer })
}

/// What becomes of the command of a process, which may wait and may run a test.
pub fn answer_to_process(command: &str, learned: &LearnedShapes) -> Option<LineAnswer> {
    let rules = RULES.as_ref()?;
    let line = ShellLine::read(command, Dialect::Bash);
    let does = learned.complete(&line, rules.classify(&line));

    let fault = ends_unnamed_programs(rules, &line).then_some(LineFault::EndsPrograms);
    let changes = Changes::of(rules, &line, &does, learned);

    Some(LineAnswer { fault, changes, running: RunningLine::default() })
}

/// The first thing that speaks against the line.
fn fault_of(rules: &Rules, line: &ShellLine<'_>, does: &LineClassification<'_>) -> Option<LineFault> {
    if waits_too_long(&run_text_of(line.source), line.source) {
        return Some(LineFault::Waits);
    }

    let belongs_in_process = line
        .segments
        .iter()
        .zip(&does.segments)
        .any(|(segment, does)| is_test_or_build(does.actions) && !is_file_lint(segment));

    if belongs_in_process {
        return Some(LineFault::BelongsInProcess);
    }

    ends_unnamed_programs(rules, line).then_some(LineFault::EndsPrograms)
}

fn is_test_or_build(actions: Actions) -> bool {
    !actions.has(Action::Edit) && (actions.has(Action::Verification) || actions.has(Action::Build))
}

/// What agents taught about the commands the rules do not know, at most some seconds old.
pub async fn learned_shapes() -> laravel::Result<Arc<LearnedShapes>> {
    let kept = LEARNED.read().unwrap_or_else(PoisonError::into_inner).clone();

    if let Some((read_at, shapes)) = kept
        && read_at.elapsed() < KEPT
    {
        return Ok(shapes);
    }

    let shell = db::connection(SHELL)?;
    let taught = db::query!(shell, "SELECT shape, actions FROM shell_dynamic_learned_classifications")
        .select_as::<(String, String)>()
        .await?;
    let shapes = taught.into_iter().map(|(shape, names)| {
        let actions: Actions = names.split(',').filter_map(Action::named).collect();

        (shape, actions)
    });
    let shapes = Arc::new(shapes.collect::<LearnedShapes>());

    *LEARNED.write().unwrap_or_else(PoisonError::into_inner) = Some((Instant::now(), Arc::clone(&shapes)));

    Ok(shapes)
}
