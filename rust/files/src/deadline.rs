//! Work on a disk that may never answer.

use std::io;
use std::sync::mpsc::{RecvTimeoutError, channel};
use std::thread;
use std::time::Duration;

/// How long a disk has to answer one question.
pub const ANSWER_LIMIT: Duration = Duration::from_secs(30);

/// What the work gives, or an error once it took too long. Its thread is left behind then, as nothing ends a read that a
/// disk does not answer, so the program ends too.
pub fn within<T: Send + 'static>(limit: Duration, work: impl FnOnce() -> T + Send + 'static) -> io::Result<T> {
    let (done, waiting) = channel();

    thread::Builder::new().spawn(move || done.send(work()).ok())?;

    waiting.recv_timeout(limit).map_err(|failure| match failure {
        RecvTimeoutError::Timeout => io::Error::new(io::ErrorKind::TimedOut, "the disk does not answer"),
        RecvTimeoutError::Disconnected => io::Error::other("the question ended without an answer"),
    })
}
