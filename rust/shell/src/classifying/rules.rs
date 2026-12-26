//! The rules the journal ships, by program.

use std::borrow::Cow;
use std::collections::HashMap;

use serde::Deserialize;

use crate::ShellLine;
use crate::classifying::Unresolved;
use crate::classifying::call::classify_line;
use crate::classifying::reading::classify_by_rules;
use crate::classifying::rule::{ProgramRules, WrapperRule};
use crate::classifying::words::{Word, Words};
use crate::classifying::{LineClassification, SegmentClassification};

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

    /// What a program does with these arguments, by its own rules.
    pub(super) fn classify_program(&self, program: &str, words: &[Word<'_>]) -> SegmentClassification<'_> {
        match self.programs.get(program) {
            Some(rules) => classify_by_rules(&rules.rules, program, words),
            None => SegmentClassification::unknown(program, Unresolved::UnknownProgram),
        }
    }
}
