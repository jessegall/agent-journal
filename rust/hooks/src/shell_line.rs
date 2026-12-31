//! A shell line an agent wants to run: what speaks against it, and how it runs inside the wrapper.
//!
//! Only a line that is wholly understood is answered here. PHP looks at every other one.

use std::future::Future;
use std::sync::{Arc, LazyLock};
use std::time::Duration;

use laravel::{db, str};
use shell::{Action, Actions, Dialect, LearnedShapes, LineClassification, Rules, ShellLine, WrappedSegment, Wrapping};
use tokio::sync::RwLock;
use tokio::time::Instant;

use crate::changes::{Changes, RunsOn, named_files};
use crate::databases::SHELL;
use crate::endings::ends_unnamed_programs;
use crate::environment::prints_environment;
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

/// How long hooks share a failed read before one tries again.
const FAILURE_KEPT: Duration = Duration::from_secs(1);

/// What agents taught, with when it was read.
static LEARNED: LearnedCache = LearnedCache(RwLock::const_new(None));

/// One copy of the learned shapes, shared by hooks on this server.
struct LearnedCache(RwLock<Option<LearnedRead>>);

/// The result of the last refresh and when another may start.
struct LearnedRead {
    until: Instant,
    result: Result<Arc<LearnedShapes>, String>,
}

impl LearnedCache {
    /// Gets the fresh shapes or lets one caller read them for the others.
    async fn get(
        &self,
        read: impl Future<Output = laravel::Result<LearnedShapes>>,
    ) -> laravel::Result<Arc<LearnedShapes>> {
        if let Some(result) = Self::fresh(&*self.0.read().await) {
            return result;
        }

        let mut kept = self.0.write().await;

        if let Some(result) = Self::fresh(&kept) {
            return result;
        }

        let result = read.await.map(Arc::new);
        let duration = if result.is_ok() { KEPT } else { FAILURE_KEPT };
        *kept = Some(LearnedRead {
            until: Instant::now() + duration,
            result: result.as_ref().map(Arc::clone).map_err(ToString::to_string),
        });

        result
    }

    /// Gives back the result while the previous refresh still holds.
    fn fresh(kept: &Option<LearnedRead>) -> Option<laravel::Result<Arc<LearnedShapes>>> {
        let read = kept.as_ref().filter(|read| Instant::now() < read.until)?;
        let result = read.result.as_ref().map(Arc::clone).map_err(|error| laravel::Error::msg(error.clone()));

        Some(result)
    }
}

/// What is known of a line before it runs.
#[derive(Debug, Default)]
pub struct LineAnswer {
    /// What speaks against it; none when nothing does.
    pub fault: Option<LineFault>,
    /// What it does to the files that stay.
    pub changes: Changes,
    /// The same for an agent in its own container, which may send its own program what it likes.
    pub changes_in_container: Changes,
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
    /// It prints the environment of a program, where the key of a run stands.
    ReadsEnvironment,
}

impl LineAnswer {
    /// What it does to the files that stay, where the agent runs.
    pub const fn changes_on(&self, runs_on: RunsOn) -> Changes {
        match runs_on {
            RunsOn::Machine => self.changes,
            RunsOn::Container => self.changes_in_container,
        }
    }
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
    /// The files it names as what it changes.
    pub follows: Vec<String>,
}

/// How the program of an agent runs its lines.
#[derive(Clone, Copy, Debug)]
pub struct Running<'folder> {
    /// Whether it takes a line in place of the one that was written.
    pub takes_rewritten_lines: bool,
    /// Whether its agent may do everything, so a line that starts programs outside the wrapper gets an id as a whole.
    pub is_unrestricted: bool,
    /// The folder its lines run in, when the program reports it.
    pub follows_in: Option<&'folder str>,
}

/// What becomes of the line; none when PHP has to look at it.
pub fn answer_to(command: &str, learned: &LearnedShapes, running: Running<'_>) -> Option<LineAnswer> {
    let rules = RULES.as_ref()?;
    let line = ShellLine::read(command, Dialect::Bash);
    let wrapping = Wrapping { token_types: &TOKEN_TYPES, fills_tokens: true, marks_line: running.is_unrestricted };

    if wrapping.has_tokens(&line) && (!running.takes_rewritten_lines || !wrapping.unfilled_tokens_of(&line).is_empty())
    {
        return None;
    }

    // A command nobody knows yet runs; its agent is asked afterwards what it does.
    let does = learned.complete(&line, rules.classify(&line));

    let is_read_only = rules.proves_reading(&line, &does, Dialect::Bash);
    let changes = Changes::of(rules, &line, &does, learned, RunsOn::Machine);
    let changes_in_container = Changes::of(rules, &line, &does, learned, RunsOn::Container);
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

    Some(LineAnswer { fault, changes, changes_in_container, running: answer })
}

/// What becomes of the command of a process, which may wait and may run a test.
pub fn answer_to_process(command: &str, learned: &LearnedShapes) -> Option<LineAnswer> {
    let rules = RULES.as_ref()?;
    let line = ShellLine::read(command, Dialect::Bash);
    let does = learned.complete(&line, rules.classify(&line));

    let fault = if prints_environment(rules, &line) {
        Some(LineFault::ReadsEnvironment)
    } else {
        ends_unnamed_programs(rules, &line).then_some(LineFault::EndsPrograms)
    };
    let changes = Changes::of(rules, &line, &does, learned, RunsOn::Machine);
    let changes_in_container = Changes::of(rules, &line, &does, learned, RunsOn::Container);
    let is_read_only = rules.proves_reading(&line, &does, Dialect::Bash);
    let running = RunningLine { is_read_only, ..RunningLine::default() };

    Some(LineAnswer { fault, changes, changes_in_container, running })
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

    if prints_environment(rules, line) {
        return Some(LineFault::ReadsEnvironment);
    }

    ends_unnamed_programs(rules, line).then_some(LineFault::EndsPrograms)
}

fn is_test_or_build(actions: Actions) -> bool {
    !actions.has(Action::Edit) && (actions.has(Action::Verification) || actions.has(Action::Build))
}

/// What agents taught about the commands the rules do not know, at most some seconds old.
pub async fn learned_shapes() -> laravel::Result<Arc<LearnedShapes>> {
    LEARNED.get(read_learned_shapes()).await
}

/// Reads the learned shapes from the shell database.
async fn read_learned_shapes() -> laravel::Result<LearnedShapes> {
    let shell = db::connection(SHELL)?;
    let taught = db::query!(shell, "SELECT shape, actions FROM shell_dynamic_learned_classifications")
        .select_as::<(String, String)>()
        .await?;
    let shapes = taught.into_iter().map(|(shape, names)| {
        let actions: Actions = names.split(',').filter_map(Action::named).collect();

        (shape, actions)
    });
    Ok(shapes.collect())
}

#[cfg(test)]
mod tests {
    #![allow(clippy::unwrap_used)]

    use std::cell::Cell;

    use futures_util::future::join_all;

    use super::*;

    #[tokio::test]
    async fn concurrent_callers_refresh_expired_shapes_once() {
        let stale = Arc::new(LearnedShapes::default());
        let cache =
            LearnedCache(RwLock::new(Some(LearnedRead { until: Instant::now(), result: Ok(Arc::clone(&stale)) })));
        let reads = Cell::new(0);
        let read = || async {
            reads.set(reads.get() + 1);
            tokio::task::yield_now().await;

            Ok(LearnedShapes::default())
        };

        let shapes = join_all((0..20).map(|_| cache.get(read()))).await;

        assert_eq!(reads.get(), 1);
        let fresh = shapes.first().unwrap().as_ref().unwrap();
        assert!(!Arc::ptr_eq(fresh, &stale));
        assert!(shapes.iter().all(|result| Arc::ptr_eq(fresh, result.as_ref().unwrap())));
    }

    #[tokio::test(start_paused = true)]
    async fn concurrent_callers_share_the_failure_and_can_refresh_after_it_expires() {
        let cache = LearnedCache(RwLock::new(None));
        let reads = Cell::new(0);
        let read = || async {
            reads.set(reads.get() + 1);
            tokio::task::yield_now().await;

            Err(laravel::Error::msg("shell database unavailable"))
        };

        let results = join_all((0..20).map(|_| cache.get(read()))).await;

        assert_eq!(reads.get(), 1);
        for result in results {
            assert!(matches!(result, Err(error) if error.to_string() == "shell database unavailable"));
        }

        assert!(cache.get(read()).await.is_err());
        assert_eq!(reads.get(), 1);

        tokio::time::advance(FAILURE_KEPT).await;

        assert!(cache.get(async { Ok(LearnedShapes::default()) }).await.is_ok());
    }
}
