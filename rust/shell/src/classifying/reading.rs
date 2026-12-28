//! Fits the arguments of a call to the rules of its program.

use crate::classifying::rule::{GivenOption, KnownOption, Rule};
use crate::classifying::words::{Word, Words};
use crate::classifying::{Actions, ReadOnlyProof, SegmentClassification, Unresolved};

/// What a program does by the first of its rules that the arguments fit, or why the closest one does not fit.
pub(super) fn classify_by_rules<'r>(rules: &'r [Rule], program: &str, words: &[Word<'_>]) -> SegmentClassification<'r> {
    let mut refusal = Unresolved::UnknownSubcommand;
    let mut refused_length = None;

    for rule in rules {
        let mut words = Words::new(words);

        if !words.start_with(&rule.subcommands) {
            continue;
        }

        let length = rule.subcommands.len();
        words.advance(length);

        match Reading::of(rule, Words::new(words.rest())) {
            Ok(reading) => return reading.classification(program),
            Err(reason) if refused_length.is_none_or(|refused| length > refused) => {
                refusal = reason;
                refused_length = Some(length);
            }
            Err(_) => {}
        }
    }

    SegmentClassification::unknown(program, refusal)
}

/// The arguments of a call that fit a rule.
struct Reading<'r> {
    rule: &'r Rule,
    options: Vec<&'r KnownOption>,
    has_only_listed_options: bool,
}

impl<'r> Reading<'r> {
    /// The arguments after the subcommands read by the rule, or why they do not fit it.
    fn of(rule: &'r Rule, mut words: Words<'_, '_>) -> Result<Self, Unresolved> {
        let mut reading = Self { rule, options: Vec::new(), has_only_listed_options: words.are_written_out() };
        let mut operands = 0;
        let mut takes_options = true;

        while !words.is_at_end() {
            if takes_options && rule.ends_options_at_double_dash && words.is_at(&["--"]) {
                takes_options = false;
                words.advance(1);
            } else if let Some(text) = words.text().filter(|_| takes_options && words.is_at_option()) {
                let width = reading.read_option(text)?;
                words.advance(1);

                // A value that is written as an option may be one after all.
                if width > 1 && words.is_at_option() {
                    reading.has_only_listed_options = false;
                }

                words.advance(width - 1);
            } else if rule.operands.fits_another_after(operands) {
                operands += 1;
                words.advance(1);
            } else {
                return Err(Unresolved::UnknownSubcommand);
            }
        }

        if rule.operands.is_too_few(operands) {
            return Err(Unresolved::UnknownSubcommand);
        }

        if reading.misses_required_option() {
            return Err(Unresolved::UnknownOption);
        }

        Ok(reading)
    }

    /// Reads an option, and gives how many arguments it takes up.
    fn read_option(&mut self, text: &[u8]) -> Result<usize, Unresolved> {
        match self.rule.option_in(text) {
            GivenOption::Listed(options) => {
                let width = options.last().map_or(1, |option| option.width(text));
                self.options.extend(options);

                Ok(width)
            }
            GivenOption::Number => Ok(1),
            GivenOption::Unlisted if self.rule.accepts_unlisted_options => {
                self.has_only_listed_options = false;

                Ok(1)
            }
            GivenOption::Unlisted => Err(Unresolved::UnknownOption),
        }
    }

    /// Whether an option without which the rule does not hold was not given.
    fn misses_required_option(&self) -> bool {
        let is_given = |required: &KnownOption| self.options.iter().any(|option| std::ptr::eq(*option, required));

        self.rule.options.iter().any(|option| option.is_required && !is_given(option))
    }

    /// What the program does.
    fn classification(&self, program: &str) -> SegmentClassification<'r> {
        if self.rule.runs_unseen_source {
            return SegmentClassification::unknown(program, Unresolved::InterpretedSource);
        }

        if self.options.iter().any(|option| option.is_uncertain) {
            return SegmentClassification::unknown(program, Unresolved::UncertainOption);
        }

        SegmentClassification {
            tools: self.rule.tools.iter().map(String::as_str).collect(),
            only_reads: self.proof(),
            ..SegmentClassification::known(program, self.actions())
        }
    }

    /// What the last option that changes it makes the program do, or else what the rule says.
    fn actions(&self) -> Actions {
        let changed = self.options.iter().rev().map(|option| option.actions).find(|actions| !actions.is_empty());

        changed.unwrap_or(self.rule.actions)
    }

    /// How sure it is that the program leaves every file as it is.
    fn proof(&self) -> ReadOnlyProof {
        match self.rule.only_reads {
            ReadOnlyProof::WithListedOptions if !self.has_only_listed_options => ReadOnlyProof::Unproven,
            proof => proof,
        }
    }
}
