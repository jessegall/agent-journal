//! What agents said about commands the rules do not know, kept by the shape of the command.

use std::collections::HashMap;

use crate::classifying::call::folder_and_name;
use crate::classifying::{Actions, LineClassification, SegmentClassification, Unresolved};
use crate::{Argument, Segment, ShellLine};

/// The most characters of a plain word; anything longer is a value.
const WORD_LENGTH: usize = 24;

/// The most digits of a plain word; one with more is a value, such as a key or an id.
const WORD_DIGITS: usize = 4;

/// The actions agents gave, by the shape of the command.
#[derive(Clone, Debug, Default)]
pub struct LearnedShapes(HashMap<String, Actions>);

impl LearnedShapes {
    /// The classification, with what agents said about each command that only the rules do not know.
    pub fn complete<'r>(&self, line: &ShellLine<'_>, ruled: LineClassification<'r>) -> LineClassification<'r> {
        let segments = line.segments.iter().zip(ruled.segments);

        LineClassification {
            segments: segments.map(|(segment, ruled)| self.complete_segment(segment, ruled)).collect(),
            ..ruled
        }
    }

    /// The classification of one command, or what agents said about it.
    fn complete_segment<'r>(
        &self,
        segment: &Segment<'_>,
        ruled: SegmentClassification<'r>,
    ) -> SegmentClassification<'r> {
        if ruled.is_known() || !ruled.unresolved.iter().copied().all(Unresolved::is_unknown_to_rules) {
            return ruled;
        }

        let Some(written) = segment.program.as_ref().and_then(Argument::literal) else {
            return ruled;
        };
        let (_, name) = folder_and_name(&written);
        let name = String::from_utf8_lossy(name);

        match self.0.get(&shape_of(segment, &name)) {
            Some(actions) => SegmentClassification::known(&name, *actions),
            None => ruled,
        }
    }
}

impl FromIterator<(String, Actions)> for LearnedShapes {
    fn from_iter<T: IntoIterator<Item = (String, Actions)>>(shapes: T) -> Self {
        Self(shapes.into_iter().collect())
    }
}

/// The shape of a command: its program, and each argument as itself when it is an option or a plain word, and else as
/// what it is, such as a path. Several of the same after each other count once.
pub fn shape_of(segment: &Segment<'_>, program: &str) -> String {
    let mut parts = vec![program.to_owned()];

    for argument in &segment.arguments {
        let part = shape_of_argument(argument);

        if !part.starts_with('<') || parts.last() != Some(&part) {
            parts.push(part);
        }
    }

    parts.join(" ")
}

/// How an argument stands in a shape.
fn shape_of_argument(argument: &Argument<'_>) -> String {
    let Some(text) = argument.literal() else {
        return "<dynamic>".to_owned();
    };

    let part = if text.starts_with(b"-") {
        option_name_of(&text)
    } else if !text.is_empty() && text.iter().all(u8::is_ascii_digit) {
        b"<number>"
    } else if text.contains(&b'/') || ends_as_file(&text) {
        b"<path>"
    } else if argument.is_quoted() || text.contains(&b' ') {
        b"<text>"
    } else if is_plain_word(&text) {
        &*text
    } else {
        b"<value>"
    };

    String::from_utf8_lossy(part).into_owned()
}

/// The name of an option: without its value, and only its letter when that is glued to it, as in `-Isrc/lib`.
fn option_name_of(option: &[u8]) -> &[u8] {
    let name = option.split(|byte| *byte == b'=').next().unwrap_or(option);
    let dashes = name.iter().take_while(|byte| **byte == b'-').count();
    let has_glued_value =
        matches!(name, [b'-', letter, value, ..] if letter.is_ascii_alphabetic() && !value.is_ascii_alphabetic());

    if !has_glued_value && name.get(dashes..).is_some_and(is_plain_word) {
        return name;
    }

    let end = str::from_utf8(name).ok().and_then(|text| text.char_indices().nth(2)).map_or(name.len(), |(end, _)| end);

    name.get(..end).unwrap_or(name)
}

/// Whether the text ends as the name of a file does, with a dot and up to five letters or digits.
fn ends_as_file(text: &[u8]) -> bool {
    text.iter()
        .rposition(|byte| *byte == b'.')
        .and_then(|dot| text.get(dot + 1..))
        .is_some_and(|extension| (1..=5).contains(&extension.len()) && extension.iter().all(u8::is_ascii_alphanumeric))
}

/// Whether the text is a word such as a subcommand, and not a value such as a key.
fn is_plain_word(text: &[u8]) -> bool {
    let is_part = |byte: &u8| byte.is_ascii_alphanumeric() || b"._:+-".contains(byte);

    text.first().is_some_and(u8::is_ascii_alphabetic)
        && text.len() <= WORD_LENGTH
        && text.iter().all(is_part)
        && text.iter().filter(|byte| byte.is_ascii_digit()).count() <= WORD_DIGITS
}
