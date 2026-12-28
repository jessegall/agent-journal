//! A line and the commands in it.

use crate::grammar::{List, parse, parse_through};
use crate::lexing::lex;
use crate::{Argument, Limit, Reason, Redirect, Refusal, Span};

/// A shell line, read into the commands it runs.
#[derive(Clone, Debug, PartialEq)]
pub struct ShellLine<'a> {
    /// The line as it was written.
    pub source: &'a str,
    /// How far it could be read.
    pub outcome: Outcome,
    /// The commands in it, in order; those of a substitution stand after the command it is in.
    pub segments: Vec<Segment<'a>>,
    /// The redirects of its subshells and groups.
    pub compound_redirects: Vec<Redirect<'a>>,
    /// Why it was refused.
    pub refusal: Option<Refusal>,
}

impl<'a> ShellLine<'a> {
    /// The line read into its commands, or without any and with the reason when it could not be read.
    pub fn read(source: &'a str, dialect: Dialect) -> Self {
        Self::read_whole(source, dialect).unwrap_or_else(|refusal| Self {
            source,
            outcome: refusal.reason.outcome(),
            segments: Vec::new(),
            compound_redirects: Vec::new(),
            refusal: Some(refusal),
        })
    }

    /// The line with the commands inside its loops and conditions among the others, which only serves to prove what all of
    /// them do; none when one of them cannot be read.
    pub(crate) fn read_through(source: &'a str, dialect: Dialect) -> Option<Self> {
        let tokens = lex(source.as_bytes(), dialect).ok()?;
        let list = parse_through(&tokens, source.len()).ok()?;

        Self::of(source, &list).ok().filter(|line| line.outcome == Outcome::Complete)
    }

    /// The text of the line a command covers.
    pub fn text_of(&self, segment: &Segment<'_>) -> &'a [u8] {
        segment.span.slice(self.source.as_bytes())
    }

    /// Whether the line is one command and nothing more.
    pub fn is_single_command(source: &str) -> bool {
        let command = source.trim_matches([' ', '\t', '\n', '\r', '\0', '\x0B']);
        let line = ShellLine::read(command, Dialect::Bash);

        match line.segments.as_slice() {
            [segment] => line.outcome == Outcome::Complete && line.text_of(segment) == command.as_bytes(),
            _ => false,
        }
    }

    /// The line read into its commands.
    fn read_whole(source: &'a str, dialect: Dialect) -> Result<Self, Refusal> {
        let tokens = lex(source.as_bytes(), dialect)?;
        let list = parse(&tokens, source.len())?;

        Self::of(source, &list)
    }

    /// The line that consists of these commands.
    fn of(source: &'a str, list: &List<'a>) -> Result<Self, Refusal> {
        let mut segments = Vec::new();
        list.push_segments(Join::End, &mut segments);

        if Limit::Segments.is_passed_by(segments.len()) {
            return Err(Reason::PastLimit(Limit::Segments).at(0));
        }

        let mut compound_redirects = Vec::new();
        list.push_compound_redirects(&mut compound_redirects);

        let outcome = if list.is_supported() { Outcome::Complete } else { Outcome::Unsupported };

        Ok(Self { source, outcome, segments, compound_redirects, refusal: None })
    }
}

/// One command of a line: a program with its arguments, or only assignments and redirects.
#[derive(Clone, Debug, PartialEq)]
pub struct Segment<'a> {
    /// Where it stands in the line.
    pub span: Span,
    /// The variables set before the program.
    pub assignments: Vec<Argument<'a>>,
    /// The program it runs.
    pub program: Option<Argument<'a>>,
    /// The arguments after the program.
    pub arguments: Vec<Argument<'a>>,
    /// Where it reads and writes.
    pub redirects: Vec<Redirect<'a>>,
    /// How the command after it is joined to it.
    pub join: Join,
}

/// How a command is joined to the one after it.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Join {
    /// `&&`
    And,
    /// `||`
    Or,
    /// `|`
    Pipe,
    /// `|&`
    PipeWithErrors,
    /// `;` or a newline
    Sequence,
    /// `&`
    Background,
    /// Nothing comes after it.
    End,
}

/// How far a line could be read.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Outcome {
    /// All of it.
    Complete,
    /// Not the parts with a construct that is not read, such as a loop.
    Unsupported,
    /// Nothing, as it is no valid shell.
    Invalid,
    /// Nothing, as it is too much.
    LimitExceeded,
}

/// The shell a line is written for.
#[derive(Clone, Copy, Debug, Default, PartialEq, Eq)]
pub enum Dialect {
    /// Bash.
    #[default]
    Bash,
    /// Zsh.
    Zsh,
    /// The plain shell.
    Sh,
}

impl Dialect {
    /// Whether it has `<(...)` and `>(...)`.
    pub const fn has_process_substitution(self) -> bool {
        !matches!(self, Self::Sh)
    }
}
