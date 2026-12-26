//! Reads the pieces a word is made of.

use std::borrow::Cow;

use crate::lexing::cursor::{BOUNDARIES, Cursor};
use crate::lexing::token::Token;
use crate::lexing::token_reader;
use crate::{Reason, Refusal, Span, Value, ValueType};

/// The bytes a backslash takes the meaning of inside double quotes.
const ESCAPABLE: &[u8] = b"$`\"\\\n";

/// The bytes besides letters, `_` and `{` that name a parameter after a `$`.
const SPECIAL_PARAMETERS: &[u8] = b"0123456789@*#?$!-";

/// The piece at the cursor.
pub(super) fn read_value<'a>(cursor: &mut Cursor<'a>) -> Result<Value<'a>, Refusal> {
    let start = cursor.position();

    if cursor.is_at(b'\\') {
        return Ok(read_escape(cursor));
    }

    if cursor.is_at(b'\'') || cursor.starts_with("$'") {
        return read_single_quoted(cursor);
    }

    if cursor.is_at(b'"') || cursor.starts_with("$\"") {
        return read_double_quoted(cursor);
    }

    if let Some(value) = read_expansion(cursor)? {
        return Ok(value);
    }

    if cursor.starts_process_substitution() {
        return read_substitution(cursor, ValueType::ProcessSubstitution);
    }

    cursor.advance(1);
    cursor.skip_until(&[BOUNDARIES, b"\\'\"$`"].concat());

    Ok(value_from(cursor, start, ValueType::Literal))
}

/// The pieces of text in which only parameters, sums and substitutions count, up to the closing byte or to the end.
pub(super) fn read_expanding<'a>(cursor: &mut Cursor<'a>, closing: Option<u8>) -> Result<Vec<Value<'a>>, Refusal> {
    let stops: Vec<u8> = b"\\$`".iter().copied().chain(closing).collect();
    let mut values = Vec::new();

    while !cursor.is_at_end() && cursor.peek(0) != closing {
        let start = cursor.position();

        let value = if let Some(value) = read_expansion(cursor)? {
            value
        } else if cursor.is_at(b'\\') && cursor.is_at_one_of(ESCAPABLE, 1) {
            read_escape(cursor)
        } else {
            cursor.advance(1);
            cursor.skip_until(&stops);

            value_from(cursor, start, ValueType::Literal)
        };

        values.push(value);
    }

    Ok(values)
}

/// The sum, the substitution or the parameter at the cursor; none when there is none of them.
fn read_expansion<'a>(cursor: &mut Cursor<'a>) -> Result<Option<Value<'a>>, Refusal> {
    let start = cursor.position();

    if cursor.starts_with("$((") {
        cursor.advance(1);
        cursor.skip_bracketed(b'(', b')', Reason::ArithmeticNeverCloses.at(start))?;

        return Ok(Some(value_from(cursor, start, ValueType::Arithmetic)));
    }

    if cursor.starts_with("$(") {
        return read_substitution(cursor, ValueType::CommandSubstitution).map(Some);
    }

    if cursor.is_at(b'`') {
        return read_backticks(cursor).map(Some);
    }

    if cursor.is_at(b'$') && cursor.peek(1).is_some_and(starts_parameter) {
        cursor.advance(1);
        skip_parameter(cursor, start)?;

        return Ok(Some(value_from(cursor, start, ValueType::Parameter)));
    }

    Ok(None)
}

/// Whether a parameter starts with this byte after its `$`.
fn starts_parameter(byte: u8) -> bool {
    byte == b'{' || starts_name(byte) || SPECIAL_PARAMETERS.contains(&byte)
}

/// Whether the name of a variable can start with this byte.
fn starts_name(byte: u8) -> bool {
    byte.is_ascii_alphabetic() || byte == b'_'
}

/// Moves past the parameter after its `$`.
fn skip_parameter(cursor: &mut Cursor<'_>, start: usize) -> Result<(), Refusal> {
    if cursor.is_at(b'{') {
        return cursor.skip_bracketed(b'{', b'}', Reason::ParameterNeverCloses.at(start));
    }

    let length = match cursor.peek(0) {
        Some(byte) if starts_name(byte) => {
            cursor.rest().iter().take_while(|byte| byte.is_ascii_alphanumeric() || **byte == b'_').count()
        }
        _ => 1,
    };
    cursor.advance(length);

    Ok(())
}

/// The substitution whose two opening bytes stand at the cursor.
fn read_substitution<'a>(cursor: &mut Cursor<'a>, value_type: ValueType) -> Result<Value<'a>, Refusal> {
    let start = cursor.position();

    cursor.enter()?;
    cursor.advance(2);
    let tokens = token_reader::read_substitution(cursor, start)?;
    cursor.leave();

    Ok(substitution_from(cursor, start, value_type, tokens))
}

/// The substitution between backticks at the cursor.
fn read_backticks<'a>(cursor: &mut Cursor<'a>) -> Result<Value<'a>, Refusal> {
    let start = cursor.position();
    cursor.advance(1);

    let inside = cursor.position();
    cursor.skip_to_closing(b'`', true, Reason::BacktickNeverCloses.at(start))?;

    let mut range = cursor.range(cursor.span_from(inside))?;
    let tokens = token_reader::read_range(&mut range)?;
    cursor.advance(1);

    Ok(substitution_from(cursor, start, ValueType::CommandSubstitution, tokens))
}

/// The backslash at the cursor with the byte after it; it stands for itself at the very end, and for nothing before a
/// newline.
fn read_escape<'a>(cursor: &mut Cursor<'a>) -> Value<'a> {
    let start = cursor.position();
    let escaped = Span::new(start + 1, start + 2);
    let text: Option<&'a [u8]> = match cursor.peek(1) {
        None => Some(b"\\"),
        Some(b'\n') => None,
        Some(_) => Some(escaped.slice(cursor.source)),
    };
    cursor.advance(2);

    Value::of(ValueType::Escape, cursor.span_from(start), text.map(Cow::Borrowed))
}

/// The text in single quotes at the cursor.
fn read_single_quoted<'a>(cursor: &mut Cursor<'a>) -> Result<Value<'a>, Refusal> {
    let start = cursor.position();
    let has_escapes = cursor.is_at(b'$');
    cursor.advance(if has_escapes { 2 } else { 1 });

    let inside = cursor.position();
    cursor.skip_to_closing(b'\'', has_escapes, Reason::SingleQuoteNeverCloses.at(start))?;
    let text = cursor.span_from(inside).slice(cursor.source);
    cursor.advance(1);

    Ok(Value::of(ValueType::SingleQuoted, cursor.span_from(start), Some(Cow::Borrowed(text))))
}

/// The text in double quotes at the cursor.
fn read_double_quoted<'a>(cursor: &mut Cursor<'a>) -> Result<Value<'a>, Refusal> {
    let start = cursor.position();
    cursor.advance(if cursor.is_at(b'$') { 2 } else { 1 });

    let values = read_expanding(cursor, Some(b'"'))?;

    if cursor.is_at_end() {
        return Err(Reason::DoubleQuoteNeverCloses.at(start));
    }

    cursor.advance(1);

    Ok(Value { values, ..value_from(cursor, start, ValueType::DoubleQuoted) })
}

/// The piece from an offset up to the cursor, which stands for the text there.
fn value_from<'a>(cursor: &Cursor<'a>, start: usize, value_type: ValueType) -> Value<'a> {
    let span = cursor.span_from(start);

    Value::of(value_type, span, Some(Cow::Borrowed(span.slice(cursor.source))))
}

/// The substitution from an offset up to the cursor, which runs these tokens.
fn substitution_from<'a>(
    cursor: &Cursor<'a>,
    start: usize,
    value_type: ValueType,
    tokens: Vec<Token<'a>>,
) -> Value<'a> {
    Value { tokens, ..value_from(cursor, start, value_type) }
}
