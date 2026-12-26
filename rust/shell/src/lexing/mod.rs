//! Cuts a line into tokens.

mod cursor;
mod here_documents;
mod token;
mod token_reader;
mod value_reader;

use crate::{Dialect, Limit, Reason, Refusal};
use cursor::Cursor;

pub(crate) use token::{Operator, Token};

/// The tokens of a whole line.
pub(crate) fn lex(source: &[u8], dialect: Dialect) -> Result<Vec<Token<'_>>, Refusal> {
    if Limit::SourceBytes.is_passed_by(source.len()) {
        return Err(Reason::PastLimit(Limit::SourceBytes).at(0));
    }

    let mut cursor = Cursor::new(source, dialect);
    let tokens = token_reader::read_range(&mut cursor)?;
    cursor.assert_no_body_waits()?;

    Ok(tokens)
}
