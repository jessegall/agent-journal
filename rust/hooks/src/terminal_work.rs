//! Holds a terminal's work check until the revision in its signal file changes.

use std::collections::HashMap;
use std::io::ErrorKind;
use std::path::{Path, PathBuf};
use std::process::Stdio;
use std::sync::atomic::{AtomicBool, Ordering};
use std::sync::{Arc, LazyLock, Mutex, PoisonError, Weak};
use std::time::Duration;

use laravel::OrAbort;
use laravel::http::{IntoResponse, Request, Response};
use tokio::fs::File;
use tokio::io::{AsyncBufReadExt, AsyncReadExt, BufReader};
use tokio::process::Command;
use tokio::sync::Notify;
use tokio::time::{Instant, sleep, timeout_at};

/// How long a terminal holds a question about an unchanged revision.
const WAIT: Duration = Duration::from_secs(25);

/// Terminals waiting for each signal.
static SIGNALS: LazyLock<Signals> = LazyLock::new(Signals::default);

/// Whether the service has started its directory watcher.
static WATCHING: AtomicBool = AtomicBool::new(false);

/// Waiters grouped by their opaque signal name.
#[derive(Default)]
struct Signals(Mutex<HashMap<String, Weak<Notify>>>);

impl Signals {
    /// Gets the notification shared by the terminals that wait for this name.
    fn for_key(&self, key: &str) -> Arc<Notify> {
        let mut signals = self.0.lock().unwrap_or_else(PoisonError::into_inner);
        signals.retain(|_, signal| signal.strong_count() > 0);

        if let Some(signal) = signals.get(key).and_then(Weak::upgrade) {
            return signal;
        }

        let signal = Arc::new(Notify::new());
        signals.insert(key.to_owned(), Arc::downgrade(&signal));

        signal
    }

    /// Wakes the waiters of one signal, or all waiters after a break in the watch.
    fn changed(&self, key: &str) {
        let signals = self.0.lock().unwrap_or_else(PoisonError::into_inner);

        if key == "*" {
            for signal in signals.values().filter_map(Weak::upgrade) {
                signal.notify_waiters();
            }
        } else if let Some(signal) = signals.get(key).and_then(Weak::upgrade) {
            signal.notify_waiters();
        }
    }
}

/// Returns the revision immediately for older terminals, or waits for a change.
pub async fn revision(request: Request) -> laravel::Result<Response> {
    let key = request.route("key").filter(|key| is_key(key)).or_abort(404)?;
    let folder = std::env::var_os("JOURNAL_TERMINAL_WORK").map(PathBuf::from).or_abort(503)?;
    let file = folder.join(key);

    let revision = if let Some(query) = request.uri().query() {
        let after = query.strip_prefix("after=").filter(|revision| is_revision(revision)).or_abort(400)?;

        if !WATCHING.swap(true, Ordering::Relaxed) {
            laravel::task::spawn(watch_changes(folder));
        }

        until_changed(&file, after, &SIGNALS.for_key(key)).await?
    } else {
        read_revision(&file).await?
    };

    Ok(([("cache-control", "no-store")], revision).into_response())
}

/// Returns the next revision or the current one once the question expires.
async fn until_changed(file: &Path, after: &str, signal: &Notify) -> laravel::Result<String> {
    let deadline = Instant::now() + WAIT;

    loop {
        let changed = signal.notified();
        let revision = read_revision(file).await?;

        if revision != after {
            return Ok(revision);
        }

        if timeout_at(deadline, changed).await.is_err() {
            return read_revision(file).await;
        }
    }
}

/// Reads only the revision from the named file.
async fn read_revision(file: &Path) -> laravel::Result<String> {
    let file = match File::open(file).await {
        Ok(file) => Some(file),
        Err(error) if error.kind() == ErrorKind::NotFound => None,
        Err(error) => return Err(error.into()),
    };
    let mut revision = String::new();
    file.or_abort(404)?.take(21).read_to_string(&mut revision).await?;

    is_revision(&revision).then_some(revision).or_abort(503)
}

/// Runs the single directory watch, reopening it if it ends.
async fn watch_changes(folder: PathBuf) {
    loop {
        if let Err(failure) = watch(&folder).await {
            tracing::warn!(%failure, "The terminal work directory could not be watched.");
        }

        sleep(Duration::from_secs(2)).await;
    }
}

/// Follows the kernel's notifications for the directory until the watch ends.
async fn watch(folder: &Path) -> laravel::Result<()> {
    let mut watcher = Command::new("watch-terminal-work")
        .arg(folder)
        .stdin(Stdio::null())
        .stdout(Stdio::piped())
        .kill_on_drop(true)
        .spawn()?;
    let output = watcher.stdout.take().or_abort(503)?;
    let mut lines = BufReader::new(output).lines();

    while let Some(key) = lines.next_line().await? {
        if key.is_empty() || key == "*" {
            SIGNALS.changed("*");
        } else if is_key(&key) {
            SIGNALS.changed(&key);
        }
    }

    let status = watcher.wait().await?;

    status.success().then_some(()).ok_or_else(|| laravel::Error::msg("The directory watcher stopped."))
}

/// Whether the path segment is an opaque name issued for a terminal run.
fn is_key(key: &str) -> bool {
    key.len() == 64 && key.bytes().all(|byte| matches!(byte, b'0'..=b'9' | b'a'..=b'f'))
}

/// Whether the revision fits the decimal value written by the journal.
fn is_revision(revision: &str) -> bool {
    !revision.is_empty() && revision.len() <= 20 && revision.bytes().all(|byte| byte.is_ascii_digit())
}

#[cfg(test)]
mod tests {
    #![allow(clippy::unwrap_used)]

    use super::*;

    const KEY: &str = "aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa";

    /// A signal directory with the initial revision of one terminal.
    async fn given_revision() -> (PathBuf, PathBuf) {
        let folder = std::env::temp_dir().join(format!("terminal-work-{}", laravel::str::ulid()));
        tokio::fs::create_dir(&folder).await.unwrap();
        let file = folder.join(KEY);
        tokio::fs::write(&file, "1").await.unwrap();

        (folder, file)
    }

    #[ignore = "needs the native directory watcher on PATH"]
    #[tokio::test]
    async fn a_held_question_is_released_when_an_atomic_file_replacement_changes_its_revision() {
        let (folder, file) = given_revision().await;
        let signal = SIGNALS.for_key(KEY);
        let ready = signal.notified();
        let watcher = tokio::spawn({
            let folder = folder.clone();
            async move { watch(&folder).await }
        });
        tokio::time::timeout(Duration::from_secs(2), ready).await.unwrap();

        let answer = until_changed(&file, "1", &signal);
        tokio::pin!(answer);
        assert!(futures_util::poll!(&mut answer).is_pending());

        let replacement = folder.join("next");
        tokio::fs::write(&replacement, "2").await.unwrap();
        tokio::fs::rename(&replacement, &file).await.unwrap();

        let revision = tokio::time::timeout(Duration::from_secs(2), &mut answer).await.unwrap().unwrap();
        assert_eq!(revision, "2");
        assert_eq!(until_changed(&file, "1", &signal).await.unwrap(), "2");

        watcher.abort();
        tokio::fs::remove_dir_all(&folder).await.unwrap();
    }

    #[tokio::test(start_paused = true)]
    async fn a_held_question_returns_the_same_revision_after_25_seconds() {
        let (folder, file) = given_revision().await;
        let signal = Notify::new();
        let started = Instant::now();

        assert_eq!(until_changed(&file, "1", &signal).await.unwrap(), "1");
        assert_eq!(started.elapsed(), Duration::from_secs(25));

        tokio::fs::write(&file, "2").await.unwrap();

        assert_eq!(until_changed(&file, "1", &signal).await.unwrap(), "2");
        assert!(started.elapsed() < WAIT * 2);

        tokio::fs::remove_dir_all(&folder).await.unwrap();
    }
}
