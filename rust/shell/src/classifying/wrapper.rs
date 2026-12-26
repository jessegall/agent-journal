//! What a program does that runs another one, such as `sudo`, `env`, `timeout` or `xargs`.

use crate::classifying::assignment::{doubt_of, is_assignment};
use crate::classifying::call::{Call, only_word};
use crate::classifying::rule::WrapperRule;
use crate::classifying::words::{Word, Words, is_one_of};
use crate::classifying::{ReadOnlyProof, SegmentClassification, Unresolved};

const SHELLS: [&str; 4] = ["sh", "dash", "bash", "zsh"];

/// What the call does, with the program it runs.
pub(super) fn classify<'r>(call: &Call<'_, 'r, '_>, rule: &'r WrapperRule) -> SegmentClassification<'r> {
    let mut words = Words::new(call.words);
    words.advance(rule.subcommands.len());

    let Some(unresolved) = read_own_arguments(rule, &mut words) else {
        return call.unknown(Unresolved::UnknownWrapperOption);
    };
    words.advance(rule.leading_operands);

    let own = SegmentClassification {
        unresolved,
        only_reads: rule.only_reads,
        ..SegmentClassification::known(call.program, rule.actions)
    };

    match words.rest() {
        [] if rule.runs_echo_without_command => with_command(call, rule, own, &only_word("echo")),
        [] => own,
        command => with_command(call, rule, own, command),
    }
}

/// Reads its own options and the variables it sets, up to the program it runs, and gives why those variables leave that
/// unknown; none when it gets an option its rule does not have.
fn read_own_arguments(rule: &WrapperRule, words: &mut Words<'_, '_>) -> Option<Vec<Unresolved>> {
    let mut unresolved = Vec::new();

    while let Some(text) = words.text() {
        if text == b"--" {
            words.advance(1);
            break;
        }

        if rule.takes_assignments && is_assignment(text) {
            unresolved.extend(doubt_of(text));
            words.advance(1);
        } else if words.is_at_option() {
            words.advance(rule.option_for(text)?.width(text));
        } else {
            break;
        }
    }

    Some(unresolved)
}

/// What it does itself with what the program it runs does.
fn with_command<'r>(
    call: &Call<'_, 'r, '_>,
    rule: &WrapperRule,
    own: SegmentClassification<'r>,
    command: &[Word<'_>],
) -> SegmentClassification<'r> {
    let adds_arguments = rule.runs_echo_without_command;
    let runs_shell = command.first().and_then(Option::as_deref).is_some_and(|program| is_one_of(program, &SHELLS));

    if adds_arguments && runs_shell {
        return call.unknown(Unresolved::InterpretedSource);
    }

    let mut ran = call.classify_command(command);

    // Nobody sees the arguments that `xargs` adds, so its program has to only read whatever options it gets.
    if adds_arguments && ran.only_reads != ReadOnlyProof::Always {
        ran.only_reads = ReadOnlyProof::Unproven;
    }

    own.with_children([ran])
}
