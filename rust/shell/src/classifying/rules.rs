//! The rules the journal ships, by program.

use std::borrow::Cow;
use std::collections::HashMap;

use serde::Deserialize;

use crate::classifying::call::classify_line;
use crate::classifying::reading::classify_by_rules;
use crate::classifying::redirecting::redirect_actions;
use crate::classifying::rule::{ProgramRules, WrapperRule};
use crate::classifying::words::{Word, Words};
use crate::classifying::{Action, LineClassification, SegmentClassification, Unresolved};
use crate::{Dialect, Outcome, ShellLine};

/// What the journal knows of programs, and with which it says what a line does.
#[derive(Debug)]
pub struct Rules {
    programs: HashMap<String, ProgramRules>,
    /// The program each other name stands for.
    spellings: HashMap<String, String>,
    /// The ways in which a program runs another one.
    wrappers: HashMap<String, Vec<WrapperRule>>,
}

/// The rules as their file holds them.
#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
struct RulesFile {
    programs: HashMap<String, ProgramRules>,
    /// By their program with the subcommands that make it one, such as `docker exec`.
    wrappers: HashMap<String, WrapperRule>,
}

impl Rules {
    /// The rules in the text of their file.
    pub fn from_json(json: &str) -> Result<Self, serde_json::Error> {
        let mut file: RulesFile = serde_json::from_str(json)?;
        let mut spellings = HashMap::new();
        let mut wrappers: HashMap<_, Vec<_>> = HashMap::new();

        for (name, program) in &mut file.programs {
            program.rules.sort_by_key(|rule| std::cmp::Reverse(rule.subcommands.len()));
            spellings.extend(program.spellings.iter().map(|spelling| (spelling.clone(), name.clone())));
        }

        for (name, wrapper) in file.wrappers {
            let program = name.split(' ').next().unwrap_or_default().to_owned();
            wrappers.entry(program).or_default().push(wrapper);
        }

        Ok(Self { programs: file.programs, spellings, wrappers })
    }

    /// What the line does.
    pub fn classify(&self, line: &ShellLine<'_>) -> LineClassification<'_> {
        classify_line(self, line, 0)
    }

    /// Whether it is proven that the line leaves every file as it is, by what its commands do. In a line with loops or
    /// conditions those inside them count too, and then no file may be written by name, as nobody else reads that name.
    pub fn proves_reading(&self, line: &ShellLine<'_>, does: &LineClassification<'_>, dialect: Dialect) -> bool {
        if line.outcome == Outcome::Complete {
            return does.is_read_only();
        }

        line.outcome == Outcome::Unsupported
            && ShellLine::read_through(line.source, dialect)
                .is_some_and(|whole| !writes_file(&whole) && self.classify(&whole).is_read_only())
    }

    /// The program a name stands for, or the name itself.
    pub(super) fn program_named<'n>(&'n self, name: Cow<'n, str>) -> Cow<'n, str> {
        self.spellings.get(&*name).map_or(name, |program| Cow::Borrowed(program))
    }

    /// The arguments of a program without the options before its subcommand.
    pub(super) fn without_leading_options<'w, 'a>(&self, program: &str, words: &'w [Word<'a>]) -> Cow<'w, [Word<'a>]> {
        match self.programs.get(program) {
            Some(rules) => rules.without_leading_options(words),
            None => Cow::Borrowed(words),
        }
    }

    /// The way in which this call of a program runs another one.
    pub(super) fn wrapper_of(&self, program: &str, words: &[Word<'_>]) -> Option<&WrapperRule> {
        self.wrappers.get(program)?.iter().find(|wrapper| Words::new(words).start_with(&wrapper.subcommands))
    }

    /// The separate words a known option consumes, or one for a flag with no known value.
    pub fn option_width(&self, program: &str, after: &[String], written: &str) -> usize {
        self.programs.get(program).map_or(1, |rules| rules.option_width(after, written.as_bytes()))
    }

    /// What a program does with these arguments, by its own rules.
    pub(super) fn classify_program(&self, program: &str, words: &[Word<'_>]) -> SegmentClassification<'_> {
        match self.programs.get(program) {
            Some(rules) => classify_by_rules(&rules.rules, program, words),
            None => SegmentClassification::unknown(program, Unresolved::UnknownProgram),
        }
    }
}

/// Whether the line writes to a file it names.
fn writes_file(line: &ShellLine<'_>) -> bool {
    let of_commands = line.segments.iter().flat_map(|segment| &segment.redirects);

    of_commands.chain(&line.compound_redirects).any(|redirect| redirect_actions(redirect).has(Action::Write))
}
