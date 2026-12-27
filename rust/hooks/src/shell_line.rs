//! A shell line an agent wants to run: it belongs in a process, or it runs inside the wrapper.
//!
//! Only a line that is wholly understood is answered here. PHP looks at every other one.

use std::sync::{Arc, LazyLock, PoisonError, RwLock};
use std::time::{Duration, Instant};

use laravel::{db, str};
use shell::{
    Action, Actions, Dialect, LearnedShapes, LineClassification, Outcome, Rules, Segment, SegmentClassification,
    ShellLine, WrappedSegment, Wrapping,
};

use crate::databases::SHELL;

/// The rules the journal ships for the programs it knows, which PHP reads from the same file.
pub static RULES: LazyLock<Option<Rules>> =
    LazyLock::new(|| Rules::from_json(include_str!("../../../resources/shell/classification-rules.json")).ok());

/// The sort of token whose value the wrapper fills in as a command runs.
pub const TOKEN_TYPES: [&str; 1] = ["secret"];

/// Words of a line that waits or ends programs, which PHP looks at more closely.
const WATCHED_WORDS: [&str; 2] = ["sleep", "kill"];

/// Programs that check single files within a second when they are given some, so those need no process
/// (Domain\Core\Agents\Support\FileLintReader).
const LINTERS: [&str; 18] = [
    "php",
    "sh",
    "bash",
    "dash",
    "zsh",
    "node",
    "ruby",
    "perl",
    "pint",
    "php-cs-fixer",
    "phpcs",
    "prettier",
    "eslint",
    "oxlint",
    "biome",
    "stylelint",
    "shellcheck",
    "hadolint",
];

/// How long what agents taught about commands is used before it is read again.
const KEPT: Duration = Duration::from_secs(5);

/// What agents taught, with when it was read.
static LEARNED: RwLock<Option<(Instant, Arc<LearnedShapes>)>> = RwLock::new(None);

/// What becomes of a line.
#[derive(Debug)]
pub enum LineAnswer {
    /// It belongs in a process.
    Refused,
    /// It runs.
    Runs(RunningLine),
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
}

/// How the program of an agent runs its lines.
#[derive(Clone, Copy, Debug)]
pub struct Running {
    /// Whether it takes a line in place of the one that was written.
    pub takes_rewritten_lines: bool,
    /// Whether its agent may do everything, so a line that starts programs outside the wrapper gets an id as a whole.
    pub is_unrestricted: bool,
}

/// What becomes of the line; none when PHP has to look at it.
pub fn answer_to(command: &str, learned: &LearnedShapes, running: Running) -> Option<LineAnswer> {
    if WATCHED_WORDS.iter().any(|word| command.contains(word)) {
        return None;
    }

    let line = ShellLine::read(command, Dialect::Bash);
    let wrapping = Wrapping { token_types: &TOKEN_TYPES, fills_tokens: true, marks_line: running.is_unrestricted };

    // A line that cannot be split, such as one with a loop, runs as a whole: what it waits for or ends has a watched word.
    if wrapping.has_tokens(&line) {
        return None;
    }

    let does = learned.complete(&line, RULES.as_ref()?.classify(&line));

    if does.segments.iter().any(is_unknown) {
        return None;
    }

    if let Some(verdict) = verdict_on(&line, &does) {
        return verdict;
    }

    // Nothing is proven about a line that cannot be split.
    let is_read_only = line.outcome == Outcome::Complete && does.is_read_only();
    let mut answer = RunningLine { is_read_only, ..RunningLine::default() };

    if running.takes_rewritten_lines {
        let wrapped = wrapping.wrap(&line, || str::ulid().to_string());

        if !wrapped.segments.is_empty() {
            answer.source = Some(wrapped.source);
            answer.segments = wrapped.segments;
        }
    }

    Some(LineAnswer::Runs(answer))
}

/// Whether no rule covers the part, so its agent has to say what it does.
fn is_unknown(does: &SegmentClassification<'_>) -> bool {
    !does.is_known() && does.unresolved.iter().all(|reason| reason.is_unknown_to_rules())
}

/// The answer to a line with a test or a build in it: none when it has none, and nothing in it when PHP has to tell
/// whether it only checks single files.
fn verdict_on(line: &ShellLine<'_>, does: &LineClassification<'_>) -> Option<Option<LineAnswer>> {
    let mut slow = line.segments.iter().zip(&does.segments).filter(|(_, does)| is_test_or_build(does.actions));
    let first = slow.next()?;
    let may_be_lint = std::iter::once(first).chain(slow).any(|(segment, _)| names_a_linter(segment));

    Some((!may_be_lint).then_some(LineAnswer::Refused))
}

fn is_test_or_build(actions: Actions) -> bool {
    !actions.has(Action::Edit) && (actions.has(Action::Verification) || actions.has(Action::Build))
}

/// Whether one of the words of the part is the name of a program that can check single files.
fn names_a_linter(segment: &Segment<'_>) -> bool {
    let words = segment.program.iter().chain(&segment.arguments);

    words.filter_map(|word| word.literal()).any(|word| {
        let text = String::from_utf8_lossy(&word);
        let name = text.trim_end_matches('/').rsplit('/').next().unwrap_or_default();

        LINTERS.contains(&name)
    })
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
