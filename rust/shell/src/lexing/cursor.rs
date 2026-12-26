//! A place in a line that moves on while the line is read.

use crate::lexing::here_documents::Waiting;
use crate::{Dialect, Limit, Reason, Refusal, Span};

/// The bytes a word ends at.
pub(super) const BOUNDARIES: &[u8] = b" \t\n;&|()<>";

/// A place in a line, or in a stretch of it.
pub(super) struct Cursor<'a> {
    /// The whole line.
    pub source: &'a [u8],
    /// The shell it is written for.
    pub dialect: Dialect,
    /// The here documents whose text comes after the next newline.
    pub waiting: Vec<Waiting<'a>>,
    position: usize,
    end: usize,
    depth: usize,
}

impl<'a> Cursor<'a> {
    /// The start of a whole line.
    pub fn new(source: &'a [u8], dialect: Dialect) -> Self {
        Self { source, dialect, waiting: Vec::new(), position: 0, end: source.len(), depth: 0 }
    }

    /// The start of a stretch of the same line, such as the text of a here document.
    pub fn range(&self, span: Span) -> Result<Self, Refusal> {
        let mut range = Self {
            source: self.source,
            dialect: self.dialect,
            waiting: Vec::new(),
            position: span.start,
            end: span.end.min(self.source.len()),
            depth: self.depth,
        };
        range.enter()?;

        Ok(range)
    }

    /// Goes one level deeper, which a line does with a substitution inside another one.
    pub fn enter(&mut self) -> Result<(), Refusal> {
        self.depth += 1;

        if Limit::LexingDepth.is_passed_by(self.depth) {
            return Err(Reason::PastLimit(Limit::LexingDepth).at(self.position));
        }

        Ok(())
    }

    /// Comes back up one level.
    pub fn leave(&mut self) {
        self.depth = self.depth.saturating_sub(1);
    }

    /// The offset it stands at.
    pub fn position(&self) -> usize {
        self.position
    }

    /// Whether nothing is left.
    pub fn is_at_end(&self) -> bool {
        self.position >= self.end
    }

    /// The byte so many after it; none past the end.
    pub fn peek(&self, ahead: usize) -> Option<u8> {
        let offset = self.position + ahead;

        if offset >= self.end { None } else { self.source.get(offset).copied() }
    }

    /// Whether this byte stands at it.
    pub fn is_at(&self, byte: u8) -> bool {
        self.peek(0) == Some(byte)
    }

    /// Whether one of these bytes stands so many after it.
    pub fn is_at_one_of(&self, bytes: &[u8], ahead: usize) -> bool {
        self.peek(ahead).is_some_and(|byte| bytes.contains(&byte))
    }

    /// What is left.
    pub fn rest(&self) -> &'a [u8] {
        self.source.get(self.position..self.end).unwrap_or_default()
    }

    /// Whether what is left starts with this text.
    pub fn starts_with(&self, text: &str) -> bool {
        self.rest().starts_with(text.as_bytes())
    }

    /// How many of the bytes from it on are one of these.
    pub fn count_of(&self, bytes: &[u8]) -> usize {
        self.rest().iter().take_while(|byte| bytes.contains(byte)).count()
    }

    /// The offset of the newline that ends its line, or of the end.
    pub fn line_end(&self) -> usize {
        let length = self.rest().iter().position(|byte| *byte == b'\n').unwrap_or(self.rest().len());

        self.position + length
    }

    /// Moves on by so many bytes, at most to the end.
    pub fn advance(&mut self, count: usize) {
        self.move_to(self.position + count);
    }

    /// Moves to an offset, at most to the end.
    pub fn move_to(&mut self, position: usize) {
        self.position = position.min(self.end);
    }

    /// Moves to the first of these bytes.
    pub fn skip_until(&mut self, stops: &[u8]) {
        let length = self.rest().iter().take_while(|byte| !stops.contains(byte)).count();

        self.advance(length);
    }

    /// Moves past blanks and past newlines that a backslash takes away.
    pub fn skip_blanks(&mut self) {
        loop {
            if self.is_at_one_of(b" \t", 0) {
                self.advance(1);
            } else if self.starts_with("\\\n") {
                self.advance(2);
            } else {
                return;
            }
        }
    }

    /// Moves past the bracket at it and all up to the one that closes it.
    pub fn skip_bracketed(&mut self, opening: u8, closing: u8, refusal: Refusal) -> Result<(), Refusal> {
        let mut depth = 0_usize;

        loop {
            let byte = self.peek(0).ok_or(refusal)?;

            if byte == opening {
                depth += 1;
            } else if byte == closing {
                depth = depth.saturating_sub(1);
            }

            self.advance(1);

            if depth == 0 {
                return Ok(());
            }
        }
    }

    /// Moves to the next closing byte, past those a backslash takes the meaning of when `has_escapes` holds.
    pub fn skip_to_closing(&mut self, closing: u8, has_escapes: bool, refusal: Refusal) -> Result<(), Refusal> {
        while !self.is_at(closing) {
            let byte = self.peek(0).ok_or(refusal)?;
            let count = if has_escapes && byte == b'\\' { 2 } else { 1 };

            self.advance(count);
        }

        Ok(())
    }

    /// The stretch from an offset up to it.
    pub fn span_from(&self, start: usize) -> Span {
        Span::new(start, self.position)
    }

    /// Whether a word ends at it.
    pub fn is_at_boundary(&self) -> bool {
        self.is_at_end() || self.is_at_one_of(BOUNDARIES, 0)
    }

    /// Whether `<(` or `>(` starts at it, in a shell that has them.
    pub fn starts_process_substitution(&self) -> bool {
        self.dialect.has_process_substitution() && (self.starts_with("<(") || self.starts_with(">("))
    }

    /// Refuses the line when a here document still waits for its text.
    pub fn assert_no_body_waits(&self) -> Result<(), Refusal> {
        match self.waiting.first() {
            Some(waiting) => Err(Reason::HereDocumentNeverEnds.at(waiting.redirect_position)),
            None => Ok(()),
        }
    }
}
