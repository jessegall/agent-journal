//! The way to the journal, which libraries have to give: a WebSocket, the proof inside it and HTTP/2 inside that.
//! This is all the rest of the program knows of it.

use std::future::Future;

use tokio::sync::{oneshot, watch};
use wire::Request;

/// The journal was not reached, or did not prove to be the journal.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub struct Unreachable;

/// What the machine answers.
#[derive(Debug)]
pub enum Answer {
    /// A status and a body, which is all.
    Whole {
        /// The status.
        status: u16,
        /// The body.
        body: Vec<u8>,
    },
    /// Status 200 and lines that keep coming: the value now, and each one that takes its place.
    Lines(watch::Receiver<Vec<u8>>),
}

impl Answer {
    /// A status without a body, which says nothing more.
    pub(crate) fn empty(status: u16) -> Self {
        Self::Whole { status, body: Vec::new() }
    }
}

/// One request of the journal.
pub struct Call {
    /// Its method.
    pub method: String,
    /// Its path with query.
    pub target: String,
    /// Its body, of which no more than [`most_body_bytes`] is read.
    pub body: Vec<u8>,
    /// Takes the answer.
    pub reply: oneshot::Sender<Answer>,
}

/// The most bytes read of the body of a request; 0 for one that does not exist.
pub fn most_body_bytes(method: &str, target: &str) -> usize {
    match Request::of(method, target) {
        // A program is taken from a later version on.
        Ok(Request::Program) | Err(_) => 0,
        Ok(request) => request.most_body_bytes(),
    }
}

/// The requests that come over one proven connection.
pub trait Calls: Send {
    /// The next one; none once the connection is closed.
    fn next(&mut self) -> impl Future<Output = Option<Call>> + Send;
}

/// Opens the way to the journal.
pub trait Transport: Send {
    /// What comes over a connection.
    type Calls: Calls;

    /// Connects to `/connect`, proves both sides, and serves HTTP/2 inside.
    fn open(&mut self) -> impl Future<Output = Result<Self::Calls, Unreachable>> + Send;
}
