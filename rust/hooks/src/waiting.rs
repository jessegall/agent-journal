//! Hooks that wait until PHP is done with what their agent did before.
//!
//! One look at the database serves all that wait at the same moment, however many they are.

use std::collections::{HashMap, HashSet};
use std::sync::{LazyLock, Mutex, PoisonError};
use std::time::Duration;

use laravel::{db, task};
use tokio::sync::oneshot::{self, Sender};
use tokio::time::Instant;

/// How often PHP tries a waiting hook before it sets it aside (App\Engine\Sessions\HookEventLog).
pub const MOST_ATTEMPTS: i16 = 3;

/// The time between two looks.
const BETWEEN_LOOKS: Duration = Duration::from_millis(5);

/// The time before the next look after one that failed.
const AFTER_FAULT: Duration = Duration::from_millis(250);

/// How long a hook waits at most: PHP needs far less, unless none of its workers runs.
const PATIENCE: Duration = Duration::from_secs(5);

/// How long nobody waits any more after a wait in which PHP was done with nothing at all: none of its workers runs.
const REST: Duration = Duration::from_secs(10);

/// When PHP was seen to be done with some agent, and when it was seen to be done with none.
static SEEN: Mutex<Seen> = Mutex::new(Seen { working_at: None, idle_at: None });

/// What was seen of the workers of PHP last.
struct Seen {
    working_at: Option<Instant>,
    idle_at: Option<Instant>,
}

/// Those who wait, by their agent.
static WAITING: LazyLock<Mutex<HashMap<String, Vec<Sender<()>>>>> = LazyLock::new(Mutex::default);

/// Waits until PHP has handled every tool the agent used before, and says whether it did in time.
pub async fn until_handled(actor_id: &str) -> bool {
    if is_without_workers() {
        return false;
    }

    let (sender, handled) = oneshot::channel();

    if is_first_to_wait(actor_id, sender) {
        task::spawn(look_while_some_wait());
    }

    let is_handled = matches!(tokio::time::timeout(PATIENCE, handled).await, Ok(Ok(())));

    note(is_handled);

    is_handled
}

/// Whether PHP was done with nothing during the last wait, a moment ago.
fn is_without_workers() -> bool {
    SEEN.lock().unwrap_or_else(PoisonError::into_inner).idle_at.is_some_and(|at| at.elapsed() < REST)
}

/// Remembers how a wait ended: one that lasted too long says that no worker runs, unless others were let go meanwhile.
fn note(is_handled: bool) {
    let mut seen = SEEN.lock().unwrap_or_else(PoisonError::into_inner);

    if is_handled {
        *seen = Seen { working_at: Some(Instant::now()), idle_at: None };
    } else if seen.working_at.is_none_or(|at| at.elapsed() >= PATIENCE) {
        seen.idle_at = Some(Instant::now());
    }
}

/// Adds one that waits, and says whether nobody waited yet.
fn is_first_to_wait(actor_id: &str, sender: Sender<()>) -> bool {
    let mut waiting = WAITING.lock().unwrap_or_else(PoisonError::into_inner);
    let is_first = waiting.is_empty();

    waiting.entry(actor_id.to_owned()).or_default().push(sender);

    is_first
}

/// Looks again and again whose tools are handled, until nobody waits.
async fn look_while_some_wait() {
    loop {
        tokio::time::sleep(BETWEEN_LOOKS).await;

        let actors = those_who_wait();

        if actors.is_empty() {
            return;
        }

        match behind_among(&actors).await {
            Ok(behind) => release(&actors, &behind),
            Err(fault) => {
                tracing::error!(%fault, "It cannot be seen whether PHP is done.");
                tokio::time::sleep(AFTER_FAULT).await;
            }
        }
    }
}

/// The agents for whom somebody still waits.
fn those_who_wait() -> Vec<String> {
    let mut waiting = WAITING.lock().unwrap_or_else(PoisonError::into_inner);

    waiting.retain(|_, senders| {
        senders.retain(|sender| !sender.is_closed());

        !senders.is_empty()
    });

    waiting.keys().cloned().collect()
}

/// Which of the agents PHP is not done with.
async fn behind_among(actors: &[String]) -> laravel::Result<HashSet<String>> {
    let actors = actors.join(",");
    let behind = db::query!(
        "SELECT DISTINCT actor_id::text FROM hook_events
        WHERE actor_id = ANY(string_to_array({actors}, ',')) AND attempts < {MOST_ATTEMPTS}"
    )
    .select_as::<String>()
    .await?;

    Ok(behind.into_iter().collect())
}

/// Lets those go on whose agent was looked at and is not behind.
fn release(actors: &[String], behind: &HashSet<String>) {
    let mut waiting = WAITING.lock().unwrap_or_else(PoisonError::into_inner);

    for actor_id in actors.iter().filter(|actor_id| !behind.contains(*actor_id)) {
        for sender in waiting.remove(actor_id).unwrap_or_default() {
            // One that gave up in the meantime has nobody to go on.
            let _ = sender.send(());
        }
    }
}
