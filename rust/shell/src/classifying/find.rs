//! What `find` does: it reads folders, and can delete, write and run commands.

use crate::classifying::call::Call;
use crate::classifying::words::{Words, is_one_of};
use crate::classifying::{Action, Actions, ReadOnlyProof, SegmentClassification, Unresolved};

const COMMAND_STARTS: [&str; 4] = ["-exec", "-execdir", "-ok", "-okdir"];
const COMMAND_ENDS: [&str; 2] = [";", "+"];
const WRITING_OPTIONS: [&str; 4] = ["-fprint", "-fprint0", "-fprintf", "-fls"];

/// What the call does, with every command it runs.
pub(super) fn classify<'r>(call: &Call<'_, 'r, '_>) -> SegmentClassification<'r> {
    let mut words = Words::new(call.words);
    let mut actions = Actions::of(&[Action::Read]);
    let mut commands = Vec::new();

    while !words.is_at_end() {
        if words.is_at(&COMMAND_STARTS) {
            match words.take_until(&COMMAND_ENDS) {
                Some(command) if !command.is_empty() => commands.push(call.classify_command(command)),
                _ => return call.unknown(Unresolved::UnknownWrapperOption),
            }
        } else if let Some(text) = words.text() {
            actions = actions.with(actions_of(text));
        }

        words.advance(1);
    }

    // An argument that is only known when the line runs can be `-delete`.
    let proof = if words.are_written_out() { ReadOnlyProof::WithListedOptions } else { ReadOnlyProof::Unproven };

    SegmentClassification::known(call.program, actions).with_only_reads(proof).with_children(commands)
}

/// What one of its own arguments adds.
fn actions_of(text: &[u8]) -> Actions {
    if text == b"-delete" {
        Actions::of(&[Action::Delete])
    } else if is_one_of(text, &WRITING_OPTIONS) {
        Actions::of(&[Action::Write])
    } else {
        Actions::NONE
    }
}
