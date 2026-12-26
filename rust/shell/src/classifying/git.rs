//! What `git` does: the options before its subcommand are passed over when they change nothing.

use crate::classifying::call::Call;
use crate::classifying::words::{Words, is_one_of};
use crate::classifying::{SegmentClassification, Unresolved};

const VALUED_OPTIONS: [&str; 4] = ["-C", "--git-dir", "--work-tree", "--namespace"];
const FLAGS: [&str; 5] = ["--no-pager", "--no-optional-locks", "--bare", "--literal-pathspecs", "-P"];
const VALUED_FORMS: [&str; 3] = ["--git-dir=", "--work-tree=", "--namespace="];

/// How a setting starts, in small letters, that leaves what the subcommand does as it is.
const HARMLESS_SETTINGS: [&str; 9] = [
    "user.name",
    "user.email",
    "color.",
    "advice.",
    "commit.gpgsign",
    "tag.gpgsign",
    "gc.auto",
    "init.defaultbranch",
    "rebase.autostash",
];

/// The settings that are harmless only with one of the harmless values.
const VALUED_SETTINGS: [&str; 3] = ["core.quotepath=", "core.hookspath=", "core.editor="];
const HARMLESS_VALUES: [&str; 3] = ["true", "false", "/dev/null"];

/// What the call does.
pub(super) fn classify<'r>(call: &Call<'_, 'r, '_>) -> SegmentClassification<'r> {
    let mut words = Words::new(call.words);

    while let Some(option) = words.text().filter(|_| words.is_at_option()) {
        if option == b"-c" {
            words.advance(1);

            if !words.text().is_some_and(is_harmless_setting) {
                return call.unknown(Unresolved::UncertainOption);
            }

            words.advance(1);
        } else if is_one_of(option, &VALUED_OPTIONS) {
            words.advance(2);
        } else if is_one_of(option, &FLAGS) || starts_with_one_of(option, &VALUED_FORMS) {
            words.advance(1);
        } else {
            return call.unknown(Unresolved::UnknownOption);
        }
    }

    call.by_rules(words.rest())
}

/// Whether a setting leaves what the subcommand does as it is; one that names a program, such as a pager, does not.
fn is_harmless_setting(setting: &[u8]) -> bool {
    let setting = setting.to_ascii_lowercase();
    let value = VALUED_SETTINGS.iter().find_map(|name| setting.strip_prefix(name.as_bytes()));

    starts_with_one_of(&setting, &HARMLESS_SETTINGS)
        || value.is_some_and(|value| starts_with_one_of(value, &HARMLESS_VALUES))
}

/// Whether the text starts with one of the others.
fn starts_with_one_of(text: &[u8], starts: &[&str]) -> bool {
    starts.iter().any(|start| text.starts_with(start.as_bytes()))
}
