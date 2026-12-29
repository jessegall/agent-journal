//! Why something was not taken.

use std::fmt;

/// The reason a request or a message is refused. It never repeats what it was given.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Refusal {
    /// It is larger than its limit, so nothing of it was read.
    TooLarge,
    /// It is not of the form asked for: a field is unknown, missing or has a value that cannot be.
    Malformed,
    /// No request of this method and path exists.
    UnknownRequest,
    /// The signature does not hold for these bytes and this key.
    BadSignature,
    /// It names another machine.
    OtherMachine,
    /// It names another first meeting.
    OtherMeeting,
    /// It names another key than the one this machine shows.
    OtherKey,
}

impl fmt::Display for Refusal {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(match self {
            Self::TooLarge => "too large",
            Self::Malformed => "not of the form asked for",
            Self::UnknownRequest => "no such request",
            Self::BadSignature => "the signature does not hold",
            Self::OtherMachine => "for another machine",
            Self::OtherMeeting => "for another first meeting",
            Self::OtherKey => "for another key",
        })
    }
}

impl std::error::Error for Refusal {}
