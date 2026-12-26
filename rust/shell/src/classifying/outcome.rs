//! What is known of a line and of each command in it.

use serde::Deserialize;

use crate::classifying::{Action, Actions};

/// Why it cannot be said what a command does.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Unresolved {
    /// There are no rules for the program.
    UnknownProgram,
    /// The rules of the program do not have this subcommand.
    UnknownSubcommand,
    /// The rules of the program do not have this option.
    UnknownOption,
    /// A program that runs another one got an option its rule does not have.
    UnknownWrapperOption,
    /// It runs a script that is not in the line.
    InterpretedSource,
    /// An argument that matters is only known when the line runs.
    DynamicArgument,
    /// The program is only known when the line runs, or a variable can change which one it is.
    UnresolvedExecutable,
    /// It holds shell that is not read.
    UnsupportedSyntax,
    /// An option can make it do something else.
    UncertainOption,
}

impl Unresolved {
    /// The name under which it is stored and sent.
    pub const fn name(self) -> &'static str {
        match self {
            Self::UnknownProgram => "unknown_program",
            Self::UnknownSubcommand => "unknown_subcommand",
            Self::UnknownOption => "unknown_option",
            Self::UnknownWrapperOption => "unknown_wrapper_option",
            Self::InterpretedSource => "interpreted_source",
            Self::DynamicArgument => "dynamic_argument",
            Self::UnresolvedExecutable => "unresolved_executable",
            Self::UnsupportedSyntax => "unsupported_syntax",
            Self::UncertainOption => "uncertain_option",
        }
    }

    /// Whether only the rules lack it, so what an agent said about such a command can answer.
    pub const fn is_unknown_to_rules(self) -> bool {
        matches!(self, Self::UnknownProgram | Self::UnknownSubcommand | Self::UnknownOption)
    }
}

/// How sure it is that a command leaves every file as it is, from the least to the most sure.
#[derive(Clone, Copy, Debug, Default, PartialEq, Eq, PartialOrd, Ord, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum ReadOnlyProof {
    /// Not at all.
    #[default]
    Unproven,
    /// Only with the options its rule names.
    WithListedOptions,
    /// Whatever options it gets.
    Always,
}

impl ReadOnlyProof {
    /// The name under which it is stored and sent.
    pub const fn name(self) -> &'static str {
        match self {
            Self::Unproven => "unproven",
            Self::WithListedOptions => "with_listed_options",
            Self::Always => "always",
        }
    }
}

/// What one command of a line does.
#[derive(Clone, Debug, Default, PartialEq, Eq)]
pub struct SegmentClassification<'r> {
    /// The program it runs; none when the line does not write it out, or runs none.
    pub program: Option<String>,
    /// What it does.
    pub actions: Actions,
    /// Why it is not known; empty for one that is.
    pub unresolved: Vec<Unresolved>,
    /// The tools it is, such as a test runner.
    pub tools: Vec<&'r str>,
    /// How sure it is that it leaves every file as it is.
    pub only_reads: ReadOnlyProof,
}

impl<'r> SegmentClassification<'r> {
    /// One of a program that a rule describes.
    pub(super) fn known(program: &str, actions: Actions) -> Self {
        Self { program: Some(program.to_owned()), actions, ..Self::default() }
    }

    /// One of a program that is not known for this reason.
    pub(super) fn unknown(program: &str, reason: Unresolved) -> Self {
        Self { program: Some(program.to_owned()), ..Self::unknown_without_program(reason) }
    }

    /// One of which the program is not written out, not known for this reason.
    pub(super) fn unknown_without_program(reason: Unresolved) -> Self {
        Self { unresolved: vec![reason], ..Self::default() }
    }

    /// One that runs no program.
    pub(super) fn without_program() -> Self {
        Self { only_reads: ReadOnlyProof::Always, ..Self::default() }
    }

    /// This one, as sure as given that it leaves every file as it is.
    pub(super) fn with_only_reads(self, only_reads: ReadOnlyProof) -> Self {
        Self { only_reads, ..self }
    }

    /// This one with what the commands it runs do.
    pub(super) fn with_children(mut self, children: impl IntoIterator<Item = Self>) -> Self {
        for child in children {
            self.actions = self.actions.with(child.actions);
            self.unresolved.extend(child.unresolved);
            self.tools.extend(child.tools);
            self.only_reads = self.only_reads.min(child.only_reads);
        }

        self
    }

    /// Whether everything it does is known.
    pub fn is_known(&self) -> bool {
        self.unresolved.is_empty()
    }

    /// Whether it is proven that it leaves every file as it is.
    pub fn is_read_only(&self) -> bool {
        self.is_known() && self.only_reads != ReadOnlyProof::Unproven
    }
}

/// What a line does.
#[derive(Clone, Debug, Default, PartialEq, Eq)]
pub struct LineClassification<'r> {
    /// What each command in it does, in the order of the line.
    pub segments: Vec<SegmentClassification<'r>>,
    /// What its redirects do, and what it leaves running.
    pub syntax_actions: Actions,
}

impl<'r> LineClassification<'r> {
    /// What a line that only reads may do.
    const READING: Actions = Actions::of(&[Action::Read, Action::VersionControl]);

    /// Everything it does.
    pub fn actions(&self) -> Actions {
        self.segments.iter().fold(self.syntax_actions, |all, segment| all.with(segment.actions))
    }

    /// Whether everything it does is known.
    pub fn is_known(&self) -> bool {
        self.segments.iter().all(SegmentClassification::is_known)
    }

    /// Whether it is proven that it leaves every file as it is.
    pub fn is_read_only(&self) -> bool {
        !self.segments.is_empty()
            && self.segments.iter().all(SegmentClassification::is_read_only)
            && self.actions().are_within(Self::READING)
    }

    /// This one, with nothing proven about whether it only reads.
    pub(super) fn without_proof(mut self) -> Self {
        for segment in &mut self.segments {
            segment.only_reads = ReadOnlyProof::Unproven;
        }

        self
    }

    /// The whole line as one command of the shell that runs it.
    pub(super) fn into_segment_of(self, program: &str) -> SegmentClassification<'r> {
        let shell = SegmentClassification::known(program, self.syntax_actions)
            .with_only_reads(ReadOnlyProof::Always)
            .with_children(self.segments);

        SegmentClassification { tools: Vec::new(), ..shell }
    }
}
