//! The requests the journal can make of a machine. There are no others.

use crate::{MOST_TEXT_BYTES, Refusal, Word};

/// The most bytes of `PUT /program`: the signed text with the program, its seal and the newer keys.
pub const MOST_PROGRAM_BYTES: usize = 64 * 1024 * 1024;

/// The most bytes of a signed request that carries nothing: the signature, the text and their two line ends.
const MOST_SIGNED_BYTES: usize = MOST_TEXT_BYTES + 90;

/// A request by its method and path.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Request {
    /// `GET /enroll`, only before the yes.
    Enroll,
    /// `PUT /yes`, signed.
    Yes,
    /// `GET /hello?connection=<number>`, the number this connection gets, and from protocol 2 on also
    /// `&protocol=<number>`, the one both speak from then on.
    Hello {
        /// The number of this connection.
        connection: u64,
        /// The protocol asked for; none on the first question of a connection.
        protocol: Option<u32>,
    },
    /// `GET /events?from=<number>`, which stays open.
    Events {
        /// The first event wanted.
        from: u64,
    },
    /// `PUT /program`, signed.
    Program,
}

impl Request {
    /// The request of this method and path with query, refused when there is none such.
    pub fn of(method: &str, target: &str) -> Result<Self, Refusal> {
        let (path, query) = match target.split_once('?') {
            Some((path, query)) => (path, Some(query)),
            None => (target, None),
        };

        match (method, path, query) {
            ("GET", "/enroll", None) => Ok(Self::Enroll),
            ("PUT", "/yes", None) => Ok(Self::Yes),
            ("PUT", "/program", None) => Ok(Self::Program),
            ("GET", "/hello", Some(query)) => hello_of(query),
            ("GET", "/events", Some(query)) => number_of(query, "from=").map(|from| Self::Events { from }),
            _ => Err(Refusal::UnknownRequest),
        }
    }

    /// The most bytes its body may have, known before any of it is read.
    pub fn most_body_bytes(self) -> usize {
        match self {
            Self::Enroll | Self::Hello { .. } | Self::Events { .. } => 0,
            Self::Yes => MOST_SIGNED_BYTES,
            Self::Program => MOST_PROGRAM_BYTES,
        }
    }

    /// The word signed before its text; none for a request that is not signed.
    pub fn word(self) -> Option<Word> {
        match self {
            Self::Yes => Some(Word::Yes),
            Self::Program => Some(Word::Program),
            Self::Enroll | Self::Hello { .. } | Self::Events { .. } => None,
        }
    }
}

/// The `/hello` of a query with its connection, and its protocol when it names one of 2 or higher.
fn hello_of(query: &str) -> Result<Request, Refusal> {
    let (first, second) = match query.split_once('&') {
        Some((first, second)) => (first, Some(second)),
        None => (query, None),
    };
    let connection = number_of(first, "connection=")?;
    let protocol = second.map(|second| number_of(second, "protocol=")).transpose()?;
    let protocol = protocol.map(u32::try_from).transpose().map_err(|_| Refusal::Malformed)?;

    if protocol.is_some_and(|protocol| protocol < 2) {
        return Err(Refusal::UnknownRequest);
    }

    Ok(Request::Hello { connection, protocol })
}

/// The number of the one field the query holds.
fn number_of(query: &str, name: &str) -> Result<u64, Refusal> {
    let digits = query.strip_prefix(name).ok_or(Refusal::UnknownRequest)?;
    let is_number = !digits.is_empty() && digits.bytes().all(|byte| byte.is_ascii_digit());

    if is_number { digits.parse().map_err(|_| Refusal::Malformed) } else { Err(Refusal::UnknownRequest) }
}
