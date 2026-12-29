//! A proven connection the journal asks over. The requests travel as HTTP/2, which a library has to give: this is all
//! the rest of the service knows of it.

use std::future::Future;

use wire::Request;

/// The connection is gone, or what came over it was larger than it may be.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub struct Lost;

/// What a machine answered.
#[derive(Clone, Debug, Eq, PartialEq)]
pub struct Reply {
    /// The status of the answer.
    pub status: u16,
    /// Its body.
    pub body: Vec<u8>,
}

/// The journal asks, the machine answers. Dropping it closes the connection.
pub trait Link: Send + Sync + 'static {
    /// The stream of `GET /events`.
    type Events: Events;

    /// Makes the request with this body, and reads an answer of at most so many bytes.
    fn ask(&self, request: Request, body: Vec<u8>, most: usize) -> impl Future<Output = Result<Reply, Lost>> + Send;

    /// Opens the events from this number on.
    fn events(&self, from: u64) -> impl Future<Output = Result<Self::Events, Lost>> + Send;

    /// Asks for a sign of life, answered by the machine.
    fn ping(&self) -> impl Future<Output = Result<(), Lost>> + Send;
}

/// Lines that keep coming.
pub trait Events: Send {
    /// The next line without its end, refused when it has more than `wire::MOST_EVENT_BYTES`; none once the stream
    /// ended.
    fn next(&mut self) -> impl Future<Output = Result<Option<Vec<u8>>, Lost>> + Send;
}
