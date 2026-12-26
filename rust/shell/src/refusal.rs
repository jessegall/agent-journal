//! Why a line is not read.

use crate::{Limit, Outcome};

/// Where reading a line stopped, and why.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub struct Refusal {
    /// The offset at which it stopped.
    pub position: usize,
    /// Why it stopped.
    pub reason: Reason,
}

/// The reasons for which a line is not read.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Reason {
    /// An arithmetic expansion or command never closes.
    ArithmeticNeverCloses,
    /// A backtick never closes.
    BacktickNeverCloses,
    /// A double quote never closes.
    DoubleQuoteNeverCloses,
    /// A single quote never closes.
    SingleQuoteNeverCloses,
    /// A parameter in braces never closes.
    ParameterNeverCloses,
    /// A substitution never closes.
    SubstitutionNeverCloses,
    /// The delimiter line of a here document is missing.
    HereDocumentNeverEnds,
    /// A subshell or a group holds no command.
    EmptyList,
    /// No command starts where one has to.
    CommandExpected,
    /// A redirect has no target.
    TargetExpected,
    /// The line goes on after its commands.
    TokensLeft,
    /// The line ends where more has to follow.
    TokenMissing,
    /// An array is assigned, which is not read.
    ArrayAssignment,
    /// The line goes past a limit.
    PastLimit(Limit),
}

impl Reason {
    /// What a line refused for this reason counts as.
    pub const fn outcome(self) -> Outcome {
        match self {
            Self::PastLimit(_) => Outcome::LimitExceeded,
            Self::ArrayAssignment => Outcome::Unsupported,
            _ => Outcome::Invalid,
        }
    }

    /// The refusal for this reason at an offset.
    pub(crate) const fn at(self, position: usize) -> Refusal {
        Refusal { position, reason: self }
    }
}
