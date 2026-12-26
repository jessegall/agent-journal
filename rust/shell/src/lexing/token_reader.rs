//! Reads one token after another.

use std::sync::Arc;

use crate::lexing::cursor::Cursor;
use crate::lexing::here_documents::{Waiting, place_bodies, read_bodies};
use crate::lexing::token::{Operator, RedirectToken, Token};
use crate::lexing::value_reader;
use crate::{Argument, Reason, RedirectType, Refusal};

const DIGITS: &[u8] = b"0123456789";

/// The tokens up to the end.
pub(super) fn read_range<'a>(cursor: &mut Cursor<'a>) -> Result<Vec<Token<'a>>, Refusal> {
    let mut tokens = Vec::new();

    while has_token_left(cursor) {
        read_into(cursor, &mut tokens)?;
    }

    place_bodies(&mut tokens);

    Ok(tokens)
}

/// The tokens up to the parenthesis that closes a substitution, which is read and not given.
pub(super) fn read_substitution<'a>(cursor: &mut Cursor<'a>, opening: usize) -> Result<Vec<Token<'a>>, Refusal> {
    let mut tokens = Vec::new();
    let mut depth = 0_usize;

    while has_token_left(cursor) {
        read_into(cursor, &mut tokens)?;

        match tokens.last() {
            Some(token) if token.is_operator(Operator::OpenParenthesis) => depth += 1,
            Some(token) if token.is_operator(Operator::CloseParenthesis) => {
                if depth == 0 {
                    tokens.pop();
                    place_bodies(&mut tokens);

                    return Ok(tokens);
                }

                depth -= 1;
            }
            _ => {}
        }
    }

    Err(Reason::SubstitutionNeverCloses.at(opening))
}

/// Whether a token is left after the blanks before it.
fn has_token_left(cursor: &mut Cursor<'_>) -> bool {
    cursor.skip_blanks();

    !cursor.is_at_end()
}

/// Reads the token at the cursor, and after a newline the texts of the here documents that wait for it.
fn read_into<'a>(cursor: &mut Cursor<'a>, tokens: &mut Vec<Token<'a>>) -> Result<(), Refusal> {
    let token = read_token(cursor)?;

    if let (Some(Token::Redirect(redirect)), Token::Argument(delimiter)) = (tokens.last(), &token)
        && redirect.redirect_type.opens_here_document()
    {
        let waiting = Waiting::of(redirect, delimiter, cursor.source);
        cursor.waiting.push(waiting);
    }

    let ends_line = token.is_operator(Operator::Newline);
    tokens.push(token);

    if ends_line {
        read_bodies(cursor, tokens)?;
    }

    Ok(())
}

/// The token at the cursor.
fn read_token<'a>(cursor: &mut Cursor<'a>) -> Result<Token<'a>, Refusal> {
    let start = cursor.position();

    if cursor.is_at(b'#') {
        cursor.move_to(cursor.line_end());

        return Ok(Token::Comment);
    }

    if cursor.starts_with("((") {
        cursor.skip_bracketed(b'(', b')', Reason::ArithmeticNeverCloses.at(start))?;

        return Ok(Token::Arithmetic(cursor.span_from(start)));
    }

    if !cursor.starts_process_substitution() {
        if let Some(redirect) = read_redirect(cursor) {
            return Ok(Token::Redirect(redirect));
        }

        if let Some(operator) = Operator::starting(cursor.rest()) {
            cursor.advance(operator.text().len());

            return Ok(Token::Operator(operator, cursor.span_from(start)));
        }
    }

    read_argument(cursor).map(Token::Argument)
}

/// The redirect at the cursor with the number before it; none, and nothing read, when there is no redirect.
fn read_redirect<'a>(cursor: &mut Cursor<'a>) -> Option<RedirectToken<'a>> {
    let start = cursor.position();
    let digits = cursor.count_of(DIGITS);
    let number = cursor.rest().get(..digits)?;
    let redirect_type = RedirectType::starting(cursor.rest().get(digits..)?)?;

    cursor.advance(digits + redirect_type.text().len());

    Some(RedirectToken {
        redirect_type,
        descriptor: descriptor_of(number),
        span: cursor.span_from(start),
        here_document: None,
    })
}

/// The number the digits write; the largest there is when they write a larger one, and none without digits.
fn descriptor_of(digits: &[u8]) -> Option<i64> {
    if digits.is_empty() {
        return None;
    }

    let number = digits
        .iter()
        .fold(0_i64, |number, digit| number.saturating_mul(10).saturating_add(i64::from(digit.saturating_sub(b'0'))));

    Some(number)
}

/// The word at the cursor.
fn read_argument<'a>(cursor: &mut Cursor<'a>) -> Result<Argument<'a>, Refusal> {
    let start = cursor.position();
    let mut values = Vec::with_capacity(1);

    while !cursor.is_at_boundary() || cursor.starts_process_substitution() {
        values.push(value_reader::read_value(cursor)?);
    }

    Ok(Argument { span: cursor.span_from(start), values: Arc::from(values) })
}
