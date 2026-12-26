//! The arguments of a command and what they are made of.

use std::borrow::Cow;
use std::sync::Arc;

use crate::Span;
use crate::lexing::Token;

/// One argument of a command, as it stands in the line.
#[derive(Clone, Debug, PartialEq)]
pub struct Argument<'a> {
    /// Where it stands.
    pub span: Span,
    /// The pieces it is made of, in order.
    pub values: Arc<[Value<'a>]>,
}

impl<'a> Argument<'a> {
    /// An argument of plain text that stands nowhere in a line.
    pub fn plain(text: &'a str) -> Self {
        let value = Value::of(ValueType::Literal, Span::default(), Some(Cow::Borrowed(text.as_bytes())));

        Self { span: Span::default(), values: Arc::new([value]) }
    }

    /// The text it stands for; none when a piece is only known when the line runs.
    pub fn literal(&self) -> Option<Cow<'a, [u8]>> {
        if let [value] = &*self.values
            && value.value_type.is_text()
        {
            return Some(value.text.clone().unwrap_or_default());
        }

        let mut text = Vec::new();
        push_literals(&self.values, &mut text)?;

        Some(Cow::Owned(text))
    }

    /// The pieces that run commands, also those inside double quotes.
    pub fn substitutions(&self) -> Vec<&Value<'a>> {
        let mut found = Vec::new();
        push_substitutions(&self.values, &mut found);

        found
    }

    /// Whether a piece of it is quoted.
    pub fn is_quoted(&self) -> bool {
        self.values.iter().any(|value| value.value_type.is_quoting())
    }
}

/// One piece of an argument.
#[derive(Clone, Debug, PartialEq)]
pub struct Value<'a> {
    /// What sort of piece it is.
    pub value_type: ValueType,
    /// Where it stands.
    pub span: Span,
    /// The pieces inside a double quoted one.
    pub values: Vec<Value<'a>>,
    /// The tokens a substitution runs.
    pub(crate) tokens: Vec<Token<'a>>,
    /// The text it stands for; none for one that stands for no characters.
    pub text: Option<Cow<'a, [u8]>>,
}

impl<'a> Value<'a> {
    /// A piece with nothing inside it.
    pub(crate) fn of(value_type: ValueType, span: Span, text: Option<Cow<'a, [u8]>>) -> Self {
        Self { value_type, span, values: Vec::new(), tokens: Vec::new(), text }
    }
}

/// The sorts of pieces an argument is made of.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum ValueType {
    /// Plain text.
    Literal,
    /// A backslash and the character after it.
    Escape,
    /// Text in single quotes.
    SingleQuoted,
    /// Text in double quotes.
    DoubleQuoted,
    /// A parameter such as `$HOME`.
    Parameter,
    /// A sum such as `$((1 + 2))`.
    Arithmetic,
    /// A command whose output becomes text.
    CommandSubstitution,
    /// A command whose output or input becomes a file.
    ProcessSubstitution,
}

impl ValueType {
    /// Whether it runs commands of its own.
    pub const fn is_substitution(self) -> bool {
        matches!(self, Self::CommandSubstitution | Self::ProcessSubstitution)
    }

    /// Whether its text is only known when the line runs.
    pub const fn is_expansion(self) -> bool {
        self.is_substitution() || matches!(self, Self::Parameter | Self::Arithmetic)
    }

    /// Whether it is quoted, so the shell splits nothing in it.
    pub const fn is_quoting(self) -> bool {
        matches!(self, Self::Escape | Self::SingleQuoted | Self::DoubleQuoted)
    }

    /// Whether its own text is all it stands for.
    const fn is_text(self) -> bool {
        matches!(self, Self::Literal | Self::Escape | Self::SingleQuoted)
    }
}

/// Adds the text the pieces stand for; none when one is only known when the line runs.
fn push_literals(values: &[Value<'_>], text: &mut Vec<u8>) -> Option<()> {
    for value in values {
        if value.value_type.is_expansion() {
            return None;
        }

        if value.value_type == ValueType::DoubleQuoted {
            push_literals(&value.values, text)?;
        } else {
            text.extend_from_slice(value.text.as_deref().unwrap_or_default());
        }
    }

    Some(())
}

/// Adds the pieces that run commands.
fn push_substitutions<'v, 'a>(values: &'v [Value<'a>], found: &mut Vec<&'v Value<'a>>) {
    for value in values {
        if value.value_type.is_substitution() {
            found.push(value);
        } else {
            push_substitutions(&value.values, found);
        }
    }
}
