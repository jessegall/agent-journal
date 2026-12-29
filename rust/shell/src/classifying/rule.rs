//! What the rules file says about a program.

use std::borrow::Cow;

use serde::Deserialize;

use crate::classifying::words::{Word, Words};
use crate::classifying::{Actions, ReadOnlyProof};

/// The rules of one program.
#[derive(Debug, Deserialize)]
#[serde(rename_all = "camelCase", deny_unknown_fields)]
pub(super) struct ProgramRules {
    /// The other names it goes by.
    pub spellings: Vec<String>,
    /// Its rules; the ones with the most subcommands are tried first.
    pub rules: Vec<Rule>,
    /// The options it takes before its subcommand.
    #[serde(default)]
    leading_options: Vec<KnownOption>,
    /// The subcommands that have subcommands and options of their own.
    #[serde(default)]
    groups: Vec<CommandGroup>,
}

impl ProgramRules {
    /// How many words an option consumes for this command.
    pub fn option_width(&self, after: &[String], written: &[u8]) -> usize {
        let groups = self.groups.iter().filter(|group| after.first() == Some(&group.subcommand));
        let before = self.leading_options.iter().chain(groups.flat_map(|group| &group.options));
        let local = self
            .rules
            .iter()
            .filter(|rule| rule.subcommands.starts_with(after) || after.starts_with(&rule.subcommands));

        before
            .filter(|option| option.matches(written))
            .map(|option| option.width(written))
            .chain(local.filter_map(|rule| match rule.option_in(written) {
                GivenOption::Listed(options) => options.last().map(|option| option.width(written)),
                _ => None,
            }))
            .max()
            .unwrap_or(1)
    }

    /// The arguments without the options before the subcommand, and before the subcommand of a group.
    pub fn without_leading_options<'w, 'a>(&self, words: &'w [Word<'a>]) -> Cow<'w, [Word<'a>]> {
        let rest = pass_over(&self.leading_options, words);
        let group = self.groups.iter().find(|group| Words::new(rest).is_at(&[&group.subcommand]));

        let (Some(group), Some((subcommand, after))) = (group, rest.split_first()) else {
            return Cow::Borrowed(rest);
        };
        let own = pass_over(&group.options, after);

        if own.len() == after.len() {
            return Cow::Borrowed(rest);
        }

        Cow::Owned(std::iter::once(subcommand).chain(own).cloned().collect())
    }
}

/// A subcommand with subcommands of its own, such as `compose` of docker.
#[derive(Debug, Deserialize)]
#[serde(rename_all = "camelCase", deny_unknown_fields)]
struct CommandGroup {
    subcommand: String,
    options: Vec<KnownOption>,
}

/// One rule of a program: what its subcommands do, and which options and operands they take.
#[derive(Debug, Deserialize)]
#[serde(rename_all = "camelCase", deny_unknown_fields)]
pub(super) struct Rule {
    /// The words after the program that it covers.
    pub subcommands: Vec<String>,
    /// What they do.
    pub actions: Actions,
    /// The options they take.
    pub options: Vec<KnownOption>,
    /// The operands they take.
    pub operands: OperandRule,
    /// Whether everything after `--` is an operand.
    pub ends_options_at_double_dash: bool,
    /// Whether they take a number as an option, such as `-5`.
    accepts_numeric_options: bool,
    /// The tools they are.
    #[serde(default)]
    pub tools: Vec<String>,
    /// Whether they take options the rule does not name.
    #[serde(default)]
    pub accepts_unlisted_options: bool,
    /// Whether they run a script that is not in the line.
    #[serde(default)]
    pub runs_unseen_source: bool,
    /// How sure it is that they leave every file as it is.
    #[serde(default)]
    pub only_reads: ReadOnlyProof,
}

impl Rule {
    /// What an argument written as an option is for this rule.
    pub fn option_in(&self, text: &[u8]) -> GivenOption<'_> {
        if let Some(option) = self.options.iter().find(|option| option.matches(text)) {
            return GivenOption::Listed(vec![option]);
        }

        if self.accepts_numeric_options && is_number_option(text) {
            return GivenOption::Number;
        }

        self.bundle_in(text).map_or(GivenOption::Unlisted, GivenOption::Listed)
    }

    /// The options a bundle of letters such as `-la` stands for: a first letter with its value after it, or one option
    /// to a letter of which only the last takes a value.
    fn bundle_in(&self, text: &[u8]) -> Option<Vec<&KnownOption>> {
        let letters = text.strip_prefix(b"-").filter(|letters| letters.len() > 1)?;
        let (first, last) = (letters.first()?, letters.len() - 1);

        if !letters.iter().all(u8::is_ascii_alphanumeric) {
            return None;
        }

        if let Some(option) = self.option_with_letter(*first).filter(|option| option.takes_value || option.holds_value)
        {
            return Some(vec![option]);
        }

        letters
            .iter()
            .enumerate()
            .map(|(place, letter)| {
                self.option_with_letter(*letter).filter(|option| !option.takes_value || place == last)
            })
            .collect()
    }

    /// The option with this one letter as a name.
    fn option_with_letter(&self, letter: u8) -> Option<&KnownOption> {
        self.options.iter().find(|option| option.names.iter().any(|name| name.as_bytes() == [b'-', letter]))
    }
}

/// What an argument written as an option is for a rule.
#[derive(Debug)]
pub(super) enum GivenOption<'r> {
    /// One option it names, or several in a bundle.
    Listed(Vec<&'r KnownOption>),
    /// A number, such as `-5`.
    Number,
    /// One it does not name.
    Unlisted,
}

/// An option a program takes.
#[derive(Debug, Deserialize)]
#[serde(rename_all = "camelCase", deny_unknown_fields)]
pub(super) struct KnownOption {
    names: Vec<String>,
    /// Whether a value goes with it, glued to it or as the next argument.
    #[serde(default)]
    takes_value: bool,
    /// Whether a value goes with it only when that is glued to it, so the next argument is one of its own.
    #[serde(default)]
    holds_value: bool,
    /// Whether the rule only holds with it.
    #[serde(default)]
    pub is_required: bool,
    /// What the program does with it, in place of what its rule says; empty when it changes nothing.
    #[serde(default)]
    pub actions: Actions,
    /// Whether it can make the program do something else.
    #[serde(default)]
    pub is_uncertain: bool,
}

impl KnownOption {
    /// Whether the argument is this option, alone or with its value.
    pub fn matches(&self, text: &[u8]) -> bool {
        let can_have_value = self.takes_value || self.holds_value;

        self.is_named(text) || can_have_value && self.names.iter().any(|name| carries_value(name.as_bytes(), text))
    }

    /// How many arguments it takes up: its value is the next one when the argument is only its name.
    pub fn width(&self, text: &[u8]) -> usize {
        if self.takes_value && self.is_named(text) { 2 } else { 1 }
    }

    /// Whether the argument is one of its names.
    fn is_named(&self, text: &[u8]) -> bool {
        self.names.iter().any(|name| name.as_bytes() == text)
    }
}

/// How many operands a program takes.
#[derive(Debug, Deserialize)]
#[serde(rename_all = "camelCase", deny_unknown_fields)]
pub(super) struct OperandRule {
    slots: usize,
    is_last_repeating: bool,
    minimum: usize,
}

impl OperandRule {
    /// Whether one more fits after so many.
    pub fn fits_another_after(&self, count: usize) -> bool {
        self.is_last_repeating && self.slots > 0 || count < self.slots
    }

    /// Whether so many are too few.
    pub fn is_too_few(&self, count: usize) -> bool {
        count < self.minimum
    }
}

/// A program that runs another one after its own options, such as `sudo` or `docker exec`.
#[derive(Debug, Deserialize)]
#[serde(rename_all = "camelCase", deny_unknown_fields)]
pub(super) struct WrapperRule {
    /// What it does itself.
    pub actions: Actions,
    /// The options it takes.
    options: Vec<KnownOption>,
    /// Whether variables can be set before the program it runs.
    #[serde(default)]
    pub takes_assignments: bool,
    /// How many operands of its own stand before the program it runs.
    #[serde(default)]
    pub leading_operands: usize,
    /// Whether it runs `echo` when no program is named, and adds arguments the line does not show, as `xargs` does.
    #[serde(default)]
    pub runs_echo_without_command: bool,
    /// Whether it only names the program with `-v` or `-V`, and then runs nothing, as `command` does.
    #[serde(default)]
    pub names_program: bool,
    /// The words after its own name that make it one, such as `exec`.
    #[serde(default)]
    pub subcommands: Vec<String>,
    /// How sure it is that it leaves every file as it is.
    #[serde(default)]
    pub only_reads: ReadOnlyProof,
}

impl WrapperRule {
    /// The option of it that the argument is.
    pub fn option_for(&self, text: &[u8]) -> Option<&KnownOption> {
        self.options.iter().find(|option| option.matches(text))
    }
}

/// The arguments after the options of this list they start with.
fn pass_over<'w, 'a>(options: &[KnownOption], words: &'w [Word<'a>]) -> &'w [Word<'a>] {
    let mut words = Words::new(words);

    while let Some(text) = words.text().filter(|_| words.is_at_option())
        && let Some(option) = options.iter().find(|option| option.matches(text))
    {
        words.advance(option.width(text));
    }

    words.rest()
}

/// Whether the argument is the option with its value, as `--name=value` or `-c1-80`. A value that starts with a letter
/// does not count, as it can be another option, such as `-delete`.
fn carries_value(name: &[u8], text: &[u8]) -> bool {
    let Some(value) = text.strip_prefix(name) else {
        return false;
    };

    if name.len() == 2 {
        return value.first().is_some_and(|first| !first.is_ascii_alphabetic());
    }

    name.starts_with(b"--") && value.starts_with(b"=")
}

/// Whether the text is a number written as an option, such as `-5`.
fn is_number_option(text: &[u8]) -> bool {
    text.strip_prefix(b"-").is_some_and(|digits| !digits.is_empty() && digits.iter().all(u8::is_ascii_digit))
}
