//! What `sed` does. Its script can write files and start programs by itself, so only one that prints, leaves out or
//! replaces lines is proven to only read.

use crate::classifying::call::Call;
use crate::classifying::words::{Words, is_one_of};
use crate::classifying::{ReadOnlyProof, SegmentClassification};

/// The options before the script that change nothing about what it may do.
const HARMLESS_OPTIONS: [&str; 7] = ["-n", "-E", "-r", "-nE", "-En", "-nr", "-rn"];

/// What the call does.
pub(super) fn classify<'r>(call: &Call<'_, 'r, '_>) -> SegmentClassification<'r> {
    let classification = call.by_rules(call.words);

    if only_prints(call) {
        return classification.with_only_reads(ReadOnlyProof::WithListedOptions);
    }

    classification
}

/// Whether the call is a script that only prints, and then nothing but files.
fn only_prints(call: &Call<'_, '_, '_>) -> bool {
    let mut words = Words::new(call.words);

    while words.text().is_some_and(|option| is_one_of(option, &HARMLESS_OPTIONS)) {
        words.advance(1);
    }

    if words.is_at_option() || !words.text().is_some_and(is_printing_script) {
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

/// Whether every command of the script only prints, such as `1,20p`, `/^use /d` or `s/a/b/g;$q`.
fn is_printing_script(script: &[u8]) -> bool {
    let mut rest = Some(script);

    while let Some(script) = rest {
        let Some(after) = after_command(trim_spaces(script)) else {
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

/// The script after its first command, with the lines that one is for; none for a command that may do more than print.
fn after_command(script: &[u8]) -> Option<&[u8]> {
    let mut rest = script;

    if let Some(after) = after_address(rest) {
        rest = after;

        if let Some(end) = rest.strip_prefix(b",") {
            rest = after_address(end.strip_prefix(b"+").unwrap_or(end))?;
        }

        rest = rest.strip_prefix(b"!").unwrap_or(rest);
    }

    match trim_spaces(rest) {
        [b'p' | b'd' | b'q' | b'=', after @ ..] => Some(after),
        [b's', after @ ..] => after_replacement(after),
        _ => None,
    }
}

/// The script after a line number, after the `$` of the last line or after a pattern between slashes.
fn after_address(script: &[u8]) -> Option<&[u8]> {
    if let Some(after) = script.strip_prefix(b"$") {
        return Some(after);
    }

    if let Some(pattern) = script.strip_prefix(b"/") {
        return after_pattern(pattern, b'/');
    }

    let length = script.iter().take_while(|byte| byte.is_ascii_digit()).count();

    script.get(length..).filter(|_| length > 0)
}

/// The script after the pattern, the text and the flags of an `s`; the flags that write a file or run the text are none.
fn after_replacement(script: &[u8]) -> Option<&[u8]> {
    let (&delimiter, pattern) = script.split_first()?;

    if !delimiter.is_ascii_punctuation() || delimiter == b'\\' {
        return None;
    }

    let after = after_text(after_pattern(pattern, delimiter)?, delimiter)?;
    let flags = after.iter().take_while(|flag| matches!(flag, b'g' | b'p' | b'i' | b'I' | b'0'..=b'9')).count();

    after.get(flags..)
}

/// The script after a pattern and the delimiter that ends it. One with the delimiter inside brackets is none, as not
/// every `sed` ends it at the same place.
fn after_pattern(mut pattern: &[u8], delimiter: u8) -> Option<&[u8]> {
    loop {
        pattern = match pattern {
            [b'\\', escaped, after @ ..] if *escaped != b'\n' => after,
            [b'[', set @ ..] => after_set(set, delimiter)?,
            [b'\\' | b'\n', ..] | [] => return None,
            [byte, after @ ..] if *byte == delimiter => return Some(after),
            [_, after @ ..] => after,
        };
    }
}

/// The pattern after a set of characters, such as `[^a-z]`; none for a set that holds the delimiter.
fn after_set(set: &[u8], delimiter: u8) -> Option<&[u8]> {
    let start = set.strip_prefix(b"^").unwrap_or(set);
    let start = start.strip_prefix(b"]").unwrap_or(start);
    let end = start.iter().position(|byte| *byte == b']')?;
    let (held, after) = start.split_at_checked(end)?;

    if held.iter().any(|byte| *byte == delimiter || matches!(byte, b'\n' | b'[')) {
        return None;
    }

    after.strip_prefix(b"]")
}

/// The script after the text that takes the place of a pattern, and the delimiter that ends it.
fn after_text(mut text: &[u8], delimiter: u8) -> Option<&[u8]> {
    loop {
        text = match text {
            [b'\\', escaped, after @ ..] if *escaped != b'\n' => after,
            [b'\\' | b'\n', ..] | [] => return None,
            [byte, after @ ..] if *byte == delimiter => return Some(after),
            [_, after @ ..] => after,
        };
    }
}

/// The script without the spaces it starts with.
fn trim_spaces(mut script: &[u8]) -> &[u8] {
    while let [b' ', after @ ..] = script {
        script = after;
    }

    script
}
