//! A line that is made to break the reader is refused, and never brings the program down.

use shell::{Dialect, Limit, Outcome, Reason, ShellLine, shape_of};

/// Reads a line of one piece many times after itself.
fn outcome_of(piece: &str, count: usize) -> Outcome {
    ShellLine::read(&piece.repeat(count), Dialect::Bash).outcome
}

#[test]
fn pieces_that_nest_thousands_deep_are_refused() {
    let pieces = ["$(", "\"$(", "<(", "{ ", "(", "( ", "f() ", "function f ", "a=$(", "${", "$((", "cat <<E\n$("];

    for piece in pieces {
        let outcome = outcome_of(piece, 65_000 / piece.len());

        assert_ne!(outcome, Outcome::Complete, "{piece:?}");
    }
}

#[test]
fn thousands_of_backticks_that_close_each_other_are_read() {
    assert_eq!(outcome_of("`", 65_000), Outcome::Complete);
    assert_eq!(outcome_of("`", 64_999), Outcome::Invalid);
}

#[test]
fn only_the_first_exclamation_mark_turns_a_command_around() {
    let line = ShellLine::read("! ! pwd", Dialect::Bash);
    let program = line.segments.first().and_then(|segment| segment.program.as_ref()?.literal());

    assert_eq!(program.as_deref(), Some(b"!".as_slice()));
}

#[test]
fn commands_within_the_depth_are_read_and_one_deeper_is_refused() {
    let nested = |depth: usize| format!("{}pwd{}", "$(".repeat(depth), ")".repeat(depth));

    assert_eq!(ShellLine::read(&nested(32), Dialect::Bash).outcome, Outcome::Complete);

    let refusal = ShellLine::read(&nested(33), Dialect::Bash).refusal;
    assert_eq!(refusal.map(|refusal| refusal.reason), Some(Reason::PastLimit(Limit::Depth)));
}

#[test]
fn a_line_that_is_too_long_or_holds_too_many_commands_is_refused() {
    assert_eq!(outcome_of("a", Limit::SourceBytes.most()), Outcome::Complete);
    assert_eq!(outcome_of("a", Limit::SourceBytes.most() + 1), Outcome::LimitExceeded);
    assert_eq!(outcome_of("a;", Limit::Segments.most()), Outcome::Complete);
    assert_eq!(outcome_of("a;", Limit::Segments.most() + 1), Outcome::LimitExceeded);
}

#[test]
fn a_backslash_before_a_letter_of_two_bytes_leaves_the_letter_whole() {
    let line = ShellLine::read("echo \\é", Dialect::Bash);
    let literal = line.segments.first().and_then(|segment| segment.arguments.first()?.literal());

    assert_eq!(literal.as_deref(), Some("é".as_bytes()));
}

#[test]
fn a_special_letter_of_an_option_stays_whole_in_the_shape() {
    let line = ShellLine::read("jq -\u{20ac}uro .name", Dialect::Bash);
    let shapes: Vec<_> = line.segments.iter().map(|segment| shape_of(segment, "jq")).collect();

    assert_eq!(shapes, ["jq -\u{20ac} <path>"]);
}
