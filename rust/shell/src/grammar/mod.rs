//! Reads tokens into commands.

mod construct;
mod draft;
mod node;
mod parser;

use crate::Refusal;
use crate::lexing::Token;
pub(crate) use node::List;
use parser::Parser;

/// The commands of a whole line of `length` bytes.
pub(crate) fn parse<'a>(tokens: &[Token<'a>], length: usize) -> Result<List<'a>, Refusal> {
    Parser::new(tokens, length).whole_list()
}

/// The same commands, with those inside its loops and conditions among them.
pub(crate) fn parse_through<'a>(tokens: &[Token<'a>], length: usize) -> Result<List<'a>, Refusal> {
    Parser::new(tokens, length).reading_constructs().whole_list()
}
