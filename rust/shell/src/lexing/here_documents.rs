//! Reads the text of here documents, which stands on the lines after the command.

use std::borrow::Cow;
use std::sync::Arc;

use crate::lexing::cursor::Cursor;
use crate::lexing::token::{RedirectToken, Token};
use crate::lexing::value_reader;
use crate::{Argument, HereDocument, Reason, RedirectType, Refusal, Span};

/// A here document whose text was not read yet.
pub(super) struct Waiting<'a> {
    /// Where the redirect that opens it stands.
    pub redirect_position: usize,
    delimiter: Cow<'a, [u8]>,
    is_quoted: bool,
    strips_tabs: bool,
}

impl<'a> Waiting<'a> {
    /// The one a redirect opens with this delimiter.
    pub fn of(redirect: &RedirectToken<'a>, delimiter: &Argument<'a>, source: &'a [u8]) -> Self {
        Self {
            redirect_position: redirect.span.start,
            delimiter: delimiter.literal().unwrap_or_else(|| Cow::Borrowed(delimiter.span.slice(source))),
            is_quoted: delimiter.is_quoted(),
            strips_tabs: redirect.redirect_type == RedirectType::HereDocumentStrippingTabs,
        }
    }

    /// Whether the line holds only its delimiter.
    fn ends_at(&self, line: &[u8]) -> bool {
        let tabs = if self.strips_tabs { line.iter().take_while(|byte| **byte == b'\t').count() } else { 0 };

        line.get(tabs..).unwrap_or_default() == &*self.delimiter
    }
}

/// Reads the text of each here document that waits, in the order in which they were opened.
pub(super) fn read_bodies<'a>(cursor: &mut Cursor<'a>, tokens: &mut Vec<Token<'a>>) -> Result<(), Refusal> {
    for waiting in std::mem::take(&mut cursor.waiting) {
        let body = read_body(cursor, waiting)?;
        tokens.push(Token::Body(body));
    }

    Ok(())
}

/// Gives each redirect that opens a here document the text that was read for it.
pub(super) fn place_bodies<'a>(tokens: &mut Vec<Token<'a>>) {
    if !tokens.iter().any(|token| matches!(token, Token::Body(_))) {
        return;
    }

    let (bodies, mut rest): (Vec<_>, Vec<_>) =
        std::mem::take(tokens).into_iter().partition(|token| matches!(token, Token::Body(_)));

    let redirects = rest.iter_mut().filter(|token| token.opens_here_document());

    for (redirect, body) in redirects.zip(bodies) {
        if let (Token::Redirect(redirect), Token::Body(body)) = (redirect, body) {
            redirect.here_document = Some(body);
        }
    }

    *tokens = rest;
}

/// Reads the text of one here document and moves past the line that ends it.
fn read_body<'a>(cursor: &mut Cursor<'a>, waiting: Waiting<'a>) -> Result<HereDocument<'a>, Refusal> {
    let start = cursor.position();
    let end = skip_to_delimiter(cursor, &waiting)?;
    let body = Span::new(start, end);

    let body_argument = if waiting.is_quoted {
        None
    } else {
        let values = value_reader::read_expanding(&mut cursor.range(body)?, None)?;

        Some(Argument { span: body, values: Arc::from(values) })
    };

    Ok(HereDocument {
        delimiter: waiting.delimiter,
        is_quoted: waiting.is_quoted,
        strips_tabs: waiting.strips_tabs,
        body,
        body_argument,
    })
}

/// Moves past the line that ends a here document, and gives the offset at which that line starts.
fn skip_to_delimiter(cursor: &mut Cursor<'_>, waiting: &Waiting<'_>) -> Result<usize, Refusal> {
    loop {
        let line = Span::new(cursor.position(), cursor.line_end());
        cursor.move_to(line.end);

        if waiting.ends_at(line.slice(cursor.source)) {
            cursor.advance(1);

            return Ok(line.start);
        }

        if cursor.is_at_end() {
            return Err(Reason::HereDocumentNeverEnds.at(waiting.redirect_position));
        }

        cursor.advance(1);
    }
}
