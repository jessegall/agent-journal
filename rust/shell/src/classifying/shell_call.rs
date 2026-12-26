//! What a shell does that is given a line with `-c`.

use crate::Dialect;
use crate::classifying::call::Call;
use crate::classifying::words::Words;
use crate::classifying::{SegmentClassification, Unresolved};

/// The options before `-c` that change nothing about what the line does.
const PLAIN_OPTIONS: [&str; 7] = ["-e", "-u", "-x", "-eu", "-ex", "-eux", "-o"];

/// What the line that the shell runs does; without `-c` it runs a script that is not in the line.
pub(super) fn classify<'r>(call: &Call<'_, 'r, '_>, dialect: Dialect) -> SegmentClassification<'r> {
    let mut words = Words::new(call.words);

    while words.is_at(&PLAIN_OPTIONS) {
        words.advance(if words.is_at(&["-o"]) { 2 } else { 1 });
    }

    if !words.is_at(&["-c"]) {
        return call.unknown(Unresolved::InterpretedSource);
    }

    words.advance(1);

    match words.text() {
        Some(source) => call.classify_line(source, dialect).into_segment_of(call.program),
        None => call.unknown(Unresolved::DynamicArgument),
    }
}
