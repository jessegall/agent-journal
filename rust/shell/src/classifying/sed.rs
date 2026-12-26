//! What `sed` does. Its script can write files by itself, so only one that prints lines by their number is proven to
//! only read.

use crate::classifying::call::Call;
use crate::classifying::words::Words;
use crate::classifying::{ReadOnlyProof, SegmentClassification};

/// What the call does.
pub(super) fn classify<'r>(call: &Call<'_, 'r, '_>) -> SegmentClassification<'r> {
    let classification = call.by_rules(call.words);

    if prints_lines_by_number(call) {
        return classification.with_only_reads(ReadOnlyProof::WithListedOptions);
    }

    classification
}

/// Whether the call is `-n`, a script of line numbers, and then nothing but files.
fn prints_lines_by_number(call: &Call<'_, '_, '_>) -> bool {
    let mut words = Words::new(call.words);

    if !words.is_at(&["-n"]) {
        return false;
    }

    words.advance(1);

    if !words.text().is_some_and(is_line_script) {
        return false;
    }

    words.advance(1);

    while !words.is_at_end() {
        if words.text().is_none() || words.is_at_option() {
            return false;
        }

        words.advance(1);
    }

    true
}

/// Whether the script only prints, deletes or stops at lines given by their number, such as `1,20p;$p`.
fn is_line_script(script: &[u8]) -> bool {
    let mut rest = Some(script);

    while let Some(script) = rest {
        let Some(after) = after_line_command(script) else {
            return false;
        };

        match trim_spaces(after) {
            [] => return true,
            [b';', next @ ..] => rest = Some(trim_spaces(next)).filter(|next| !next.is_empty()),
            _ => return false,
        }
    }

    true
}

/// The script after a line number, or two of them, with its command.
fn after_line_command(script: &[u8]) -> Option<&[u8]> {
    let mut rest = after_line_number(script)?;

    if let Some(end) = rest.strip_prefix(b",") {
        rest = after_line_number(end.strip_prefix(b"+").unwrap_or(end))?;
    }

    match rest {
        [b'p' | b'd' | b'q' | b'=', after @ ..] => Some(after),
        _ => None,
    }
}

/// The script after a line number, or after the `$` of the last line.
fn after_line_number(script: &[u8]) -> Option<&[u8]> {
    if let Some(after) = script.strip_prefix(b"$") {
        return Some(after);
    }

    let length = script.iter().take_while(|byte| byte.is_ascii_digit()).count();

    script.get(length..).filter(|_| length > 0)
}

/// The script without the spaces it starts with.
fn trim_spaces(mut script: &[u8]) -> &[u8] {
    while let [b' ', after @ ..] = script {
        script = after;
    }

    script
}
