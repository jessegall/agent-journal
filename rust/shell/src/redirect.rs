//! Where a command reads from and writes to.

use std::borrow::Cow;

use crate::{Argument, Span};

/// One redirect of a command, such as `2> errors.txt`.
#[derive(Clone, Debug, PartialEq)]
pub struct Redirect<'a> {
    /// What it does.
    pub redirect_type: RedirectType,
    /// The number before it, such as the 2 of `2>`.
    pub descriptor: Option<i64>,
    /// The file, the number or the delimiter after it.
    pub target: Argument<'a>,
    /// Where it stands, with its target.
    pub span: Span,
    /// The here document it opens.
    pub here_document: Option<HereDocument<'a>>,
}

impl<'a> Redirect<'a> {
    /// The arguments of it that may run commands: its target and the body of its here document.
    pub fn arguments(&self) -> impl Iterator<Item = &Argument<'a>> {
        let body = self.here_document.as_ref().and_then(|document| document.body_argument.as_ref());

        std::iter::once(&self.target).chain(body)
    }
}

/// Text a line gives to a command as its input.
#[derive(Clone, Debug, PartialEq)]
pub struct HereDocument<'a> {
    /// The line it ends at.
    pub delimiter: Cow<'a, [u8]>,
    /// Whether its delimiter is quoted, so nothing in it expands.
    pub is_quoted: bool,
    /// Whether the tabs before each of its lines are left out.
    pub strips_tabs: bool,
    /// Where its text stands.
    pub body: Span,
    /// Its text read as an argument, when it expands.
    pub body_argument: Option<Argument<'a>>,
}

/// The sorts of redirects.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum RedirectType {
    /// `&>>`
    AppendOutputAndError,
    /// `<<<`
    HereString,
    /// `<<-`
    HereDocumentStrippingTabs,
    /// `&>`
    OutputAndError,
    /// `>>`
    Append,
    /// `>|`
    Clobber,
    /// `<&`
    DuplicateInput,
    /// `>&`
    DuplicateOutput,
    /// `<>`
    ReadWrite,
    /// `<<`
    HereDocument,
    /// `<`
    Input,
    /// `>`
    Output,
}

impl RedirectType {
    /// Every sort, a longer one before a shorter one it starts with.
    const ALL: [Self; 12] = [
        Self::AppendOutputAndError,
        Self::HereString,
        Self::HereDocumentStrippingTabs,
        Self::OutputAndError,
        Self::Append,
        Self::Clobber,
        Self::DuplicateInput,
        Self::DuplicateOutput,
        Self::ReadWrite,
        Self::HereDocument,
        Self::Input,
        Self::Output,
    ];

    /// How it is written.
    pub const fn text(self) -> &'static str {
        match self {
            Self::AppendOutputAndError => "&>>",
            Self::HereString => "<<<",
            Self::HereDocumentStrippingTabs => "<<-",
            Self::OutputAndError => "&>",
            Self::Append => ">>",
            Self::Clobber => ">|",
            Self::DuplicateInput => "<&",
            Self::DuplicateOutput => ">&",
            Self::ReadWrite => "<>",
            Self::HereDocument => "<<",
            Self::Input => "<",
            Self::Output => ">",
        }
    }

    /// Whether the argument after it is the delimiter of a here document.
    pub const fn opens_here_document(self) -> bool {
        matches!(self, Self::HereDocument | Self::HereDocumentStrippingTabs)
    }

    /// The longest one the text starts with.
    pub(crate) fn starting(text: &[u8]) -> Option<Self> {
        Self::ALL.into_iter().find(|redirect| text.starts_with(redirect.text().as_bytes()))
    }
}
