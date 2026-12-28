//! What a program does that runs another one, such as `sudo`, `env`, `timeout` or `xargs`.

use crate::classifying::assignment::{doubt_of, is_assignment};
use crate::classifying::call::{Call, folder_and_name, only_word};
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
    if adds_arguments && runs_shell(call, command) {
        return call.unknown(Unresolved::InterpretedSource);
    }

    if adds_arguments && names_no_program(call, command) {
        return call.unknown(Unresolved::DynamicArgument);
    }

    let mut ran = call.classify_command(command);

    // Nobody sees the arguments that `xargs` adds, so its program has to only read whatever options it gets.
    if adds_arguments && ran.only_reads != ReadOnlyProof::Always {
        ran.only_reads = ReadOnlyProof::Unproven;
    }

    own.with_children([ran])
}

/// Whether the command is a shell, also one named by its path or run by another program, as in `command sh`.
fn runs_shell(call: &Call<'_, '_, '_>, command: &[Word<'_>]) -> bool {
    let is_shell = |word: &Word<'_>| word.as_deref().is_some_and(|word| is_one_of(folder_and_name(word).1, &SHELLS));

    let Some((Some(written), arguments)) = command.split_first() else {
        return false;
    };
    let name = String::from_utf8_lossy(folder_and_name(written).1);

    command.first().is_some_and(is_shell)
        || (call.rules.wrapper_of(&name, arguments).is_some() && arguments.iter().any(is_shell))
}

/// Whether the command is a program that runs another one and names none, so the first argument that is added names it.
fn names_no_program(call: &Call<'_, '_, '_>, command: &[Word<'_>]) -> bool {
    let Some((Some(written), arguments)) = command.split_first() else {
        return false;
    };
    let name = written.rsplit(|byte| *byte == b'/').next().unwrap_or_default();
    let Some(rule) = call.rules.wrapper_of(&String::from_utf8_lossy(name), arguments) else {
        return false;
    };

    let mut words = Words::new(arguments);
    words.advance(rule.subcommands.len());

    if read_own_arguments(rule, &mut words).is_none() {
        return false;
    }

    words.advance(rule.leading_operands);

    words.is_at_end() || names_no_program(call, words.rest())
}
