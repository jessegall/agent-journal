//! A command while it is read.

use crate::{Argument, Join, Redirect, Segment, Span, Value};

/// A command of which the words and redirects are read one after another.
pub(super) struct Draft<'a> {
    segment: Segment<'a>,
}

impl<'a> Draft<'a> {
    /// An empty command that starts at an offset.
    pub fn new(start: usize) -> Self {
        let segment = Segment {
            span: Span::new(start, start),
            assignments: Vec::new(),
            program: None,
            arguments: Vec::new(),
            redirects: Vec::new(),
            join: Join::End,
        };

        Self { segment }
    }

    /// Adds a word: an assignment, the program, or an argument after the program.
    pub fn add_argument(&mut self, argument: Argument<'a>) {
        self.segment.span.end = argument.span.end;

        if self.segment.program.is_some() {
            self.segment.arguments.push(argument);
        } else if is_assignment(&argument) {
            self.segment.assignments.push(argument);
        } else {
            self.segment.program = Some(argument);
        }
    }

    /// Adds where the command reads or writes.
    pub fn add_redirect(&mut self, redirect: Redirect<'a>) {
        self.segment.span.end = redirect.span.end;
        self.segment.redirects.push(redirect);
    }

    /// Whether only a program was read, as in the definition of a function.
    pub fn has_only_program(&self) -> bool {
        let segment = &self.segment;

        segment.program.is_some()
            && segment.arguments.is_empty()
            && segment.assignments.is_empty()
            && segment.redirects.is_empty()
    }

    /// Whether the last thing read is an assignment with nothing after its `=`, as before an array.
    pub fn ends_with_empty_assignment(&self) -> bool {
        self.segment.program.is_none()
            && self.segment.assignments.last().is_some_and(|last| {
                last.span.end == self.segment.span.end && last.literal().is_some_and(|text| text.ends_with(b"="))
            })
    }

    /// Every piece of it that runs commands.
    pub fn substitutions(&self) -> Vec<&Value<'a>> {
        let segment = &self.segment;

        segment
            .assignments
            .iter()
            .chain(&segment.program)
            .chain(&segment.arguments)
            .chain(segment.redirects.iter().flat_map(Redirect::arguments))
            .flat_map(Argument::substitutions)
            .collect()
    }

    /// The command that was read.
    pub fn into_segment(self) -> Segment<'a> {
        self.segment
    }
}

/// Whether the word sets a variable, as `NAME=value` does.
fn is_assignment(argument: &Argument<'_>) -> bool {
    argument
        .values
        .first()
        .filter(|value| !value.value_type.is_quoting())
        .and_then(|value| value.text.as_deref())
        .is_some_and(starts_assignment)
}

/// Whether the text starts with a name, an optional place in an array, an optional `+` and a `=`.
fn starts_assignment(text: &[u8]) -> bool {
    let length = text.iter().take_while(|byte| byte.is_ascii_alphanumeric() || **byte == b'_').count();
    let (name, mut rest) = text.split_at_checked(length).unwrap_or_default();

    if name.first().is_none_or(u8::is_ascii_digit) {
        return false;
    }

    if rest.first() == Some(&b'[') {
        let Some(closing) = rest.iter().position(|byte| *byte == b']') else {
            return false;
        };
        rest = rest.get(closing + 1..).unwrap_or_default();
    }

    rest.strip_prefix(b"+").unwrap_or(rest).first() == Some(&b'=')
}
