//! The tokens a line is cut into.

use crate::{Argument, HereDocument, Join, RedirectType, Span};

/// One token of a line.
#[derive(Clone, Debug, PartialEq)]
pub(crate) enum Token<'a> {
    /// A word.
    Argument(Argument<'a>),
    /// What stands between commands.
    Operator(Operator, Span),
    /// A redirect without its target.
    Redirect(RedirectToken<'a>),
    /// A sum as a command, such as `((i++))`.
    Arithmetic(Span),
    /// A comment.
    Comment,
    /// The text of a here document.
    Body(HereDocument<'a>),
}

/// A redirect without the target that follows it.
#[derive(Clone, Debug, PartialEq)]
pub(crate) struct RedirectToken<'a> {
    /// What it does.
    pub redirect_type: RedirectType,
    /// The number before it.
    pub descriptor: Option<i64>,
    /// Where it stands.
    pub span: Span,
    /// The here document it opens, once its text was read.
    pub here_document: Option<HereDocument<'a>>,
}

impl Token<'_> {
    /// Where it stands; a comment and the text of a here document are no part of a command, so they stand nowhere.
    pub fn span(&self) -> Option<Span> {
        match self {
            Self::Argument(argument) => Some(argument.span),
            Self::Operator(_, span) | Self::Arithmetic(span) => Some(*span),
            Self::Redirect(redirect) => Some(redirect.span),
            Self::Comment | Self::Body(_) => None,
        }
    }

    /// Whether it is this operator.
    pub fn is_operator(&self, operator: Operator) -> bool {
        matches!(self, Self::Operator(found, _) if *found == operator)
    }

    /// Whether it opens a here document.
    pub fn opens_here_document(&self) -> bool {
        matches!(self, Self::Redirect(redirect) if redirect.redirect_type.opens_here_document())
    }
}

/// What stands between commands.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub(crate) enum Operator {
    CaseBreak,
    AndIf,
    OrIf,
    PipeWithErrors,
    Semicolon,
    Ampersand,
    Pipe,
    OpenParenthesis,
    CloseParenthesis,
    Newline,
}

impl Operator {
    /// Every operator, a longer one before a shorter one it starts with.
    const ALL: [Self; 10] = [
        Self::CaseBreak,
        Self::AndIf,
        Self::OrIf,
        Self::PipeWithErrors,
        Self::Semicolon,
        Self::Ampersand,
        Self::Pipe,
        Self::OpenParenthesis,
        Self::CloseParenthesis,
        Self::Newline,
    ];

    /// How it is written.
    pub const fn text(self) -> &'static str {
        match self {
            Self::CaseBreak => ";;",
            Self::AndIf => "&&",
            Self::OrIf => "||",
            Self::PipeWithErrors => "|&",
            Self::Semicolon => ";",
            Self::Ampersand => "&",
            Self::Pipe => "|",
            Self::OpenParenthesis => "(",
            Self::CloseParenthesis => ")",
            Self::Newline => "\n",
        }
    }

    /// How it joins the command before it to the one after it.
    pub const fn join(self) -> Join {
        match self {
            Self::AndIf => Join::And,
            Self::OrIf => Join::Or,
            Self::Pipe => Join::Pipe,
            Self::PipeWithErrors => Join::PipeWithErrors,
            Self::Ampersand => Join::Background,
            Self::CaseBreak | Self::Semicolon | Self::OpenParenthesis | Self::CloseParenthesis | Self::Newline => {
                Join::Sequence
            }
        }
    }

    /// The longest one the text starts with.
    pub fn starting(text: &[u8]) -> Option<Self> {
        Self::ALL.into_iter().find(|operator| text.starts_with(operator.text().as_bytes()))
    }
}
