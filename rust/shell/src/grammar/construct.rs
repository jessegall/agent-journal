//! The constructs of the shell that are passed over and not read.

/// A construct that is passed over.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub(super) enum Construct {
    Loop,
    Conditional,
    Case,
    Arithmetic,
    Function,
}

impl Construct {
    /// The one a word opens where a command can start.
    pub fn opened_by(word: &[u8]) -> Option<Self> {
        match word {
            b"for" | b"while" | b"until" | b"select" => Some(Self::Loop),
            b"if" => Some(Self::Conditional),
            b"case" => Some(Self::Case),
            b"function" => Some(Self::Function),
            _ => None,
        }
    }

    /// Whether a word such as `done` ends it.
    pub fn has_closer(self) -> bool {
        matches!(self, Self::Loop | Self::Conditional | Self::Case)
    }
}

/// Whether the word ends the commands before it inside a loop or a conditional.
pub(super) fn ends_inner_list(word: &[u8]) -> bool {
    matches!(word, b"do" | b"done" | b"then" | b"elif" | b"else" | b"fi")
}

/// Whether the word ends a loop, a conditional or a case.
pub(super) fn is_closer(word: &[u8]) -> bool {
    matches!(word, b"done" | b"fi" | b"esac")
}

/// Whether a command starts after the word.
pub(super) fn starts_command(word: &[u8]) -> bool {
    matches!(word, b"do" | b"then" | b"else" | b"elif" | b"!" | b"{" | b"}")
}
