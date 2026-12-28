//! Says what a line does, one call of a program after another.

use std::borrow::Cow;

use crate::classifying::redirecting::{redirect_actions, redirect_doubts};
use crate::classifying::words::{Word, is_one_of};
use crate::classifying::{
    Action, Actions, LineClassification, ReadOnlyProof, Rules, SegmentClassification, Unresolved, assignment, find,
    git, sed, shell_call, wrapper,
};
use crate::{Argument, Dialect, Join, Limit, Outcome, Segment, ShellLine, ValueType};

/// The folders of the programs of the machine itself; one of the same name elsewhere can be any program.
const MACHINE_FOLDERS: [&str; 2] = ["/bin", "/usr/bin"];

/// The expansions in which a line can hold a command that is not read out of it. A shell leaves a backslash with a newline
/// out, so what follows it belongs to the `$`.
const HIDING_EXPANSIONS: [&str; 3] = ["$((", "$[", "$\\\n"];

/// How a test compares numbers.
const NUMBER_COMPARISONS: [&str; 6] = ["-eq", "-ne", "-lt", "-le", "-gt", "-ge"];

/// What can stand in a parameter such as `${FOLDER:-/tmp}` that starts a command, or has the shell read its value as one.
const HIDING_IN_PARAMETER: [char; 7] = ['$', '`', '(', '@', '!', '[', '='];

/// What the line does, run by so many others.
pub(super) fn classify_line<'r>(rules: &'r Rules, line: &ShellLine<'_>, depth: usize) -> LineClassification<'r> {
    let classification = LineClassification {
        segments: line.segments.iter().map(|segment| classify_segment(rules, segment, depth)).collect(),
        syntax_actions: syntax_actions_of(line),
    };

    let hides_command = HIDING_EXPANSIONS.iter().any(|expansion| line.source.contains(expansion))
        || has_hiding_parameter(line.source)
        || has_bare_subscript(line.source);
    // A file that is only known when the line runs, or that is a device, can be written as well.
    let writes_unknown = line.compound_redirects.iter().any(|redirect| redirect_doubts(redirect).is_some());

    if hides_command || writes_unknown {
        return classification.without_proof();
    }

    classification
}

/// Whether a parameter of the line can hold a command: any that is more than a name with a plain text for when it is
/// empty, or with a plain part to cut off or replace.
fn has_hiding_parameter(source: &str) -> bool {
    source.split("${").skip(1).any(|after| {
        let Some((inside, _)) = after.split_once('}') else {
            return true;
        };
        let rest = inside.trim_start_matches(|letter: char| letter.is_ascii_alphanumeric() || letter == '_');
        let is_plain = rest.is_empty() || rest.starts_with([':', '-', '+', '#', '%', '/']);
        let is_part = rest.starts_with(':') && !rest.starts_with(":-") && !rest.starts_with(":+");

        rest.len() == inside.len() || !is_plain || is_part || rest.contains(HIDING_IN_PARAMETER)
    })
}

/// Whether a parameter without braces is followed by a subscript, as in `$x[$b]`. To Bash that is plain text; zsh, which
/// runs the lines on a Mac, works it out as a sum and runs a command it finds in there.
fn has_bare_subscript(source: &str) -> bool {
    source.split('$').skip(1).any(|after| {
        // One of the shell's own, such as `$@`, or a name.
        let rest = after.strip_prefix(['@', '*', '#', '?', '!', '-']).unwrap_or_else(|| {
            after.trim_start_matches(|letter: char| letter.is_ascii_alphanumeric() || letter == '_')
        });

        rest.starts_with('[')
    })
}

/// The text of an argument; none for one that is only known when the line runs, as `{a,b}` is two of them.
fn word_of<'a>(argument: &Argument<'a>) -> Word<'a> {
    argument.literal().filter(|_| !has_choice_in_braces(argument))
}

/// Whether an unquoted part between braces holds a list or a range, of which the shell makes several arguments.
fn has_choice_in_braces(argument: &Argument<'_>) -> bool {
    let plain: Vec<u8> = argument
        .values
        .iter()
        .flat_map(|value| match value.value_type {
            ValueType::Literal => value.text.as_deref().unwrap_or_default(),
            _ => b"-",
        })
        .copied()
        .collect();

    plain.split(|byte| *byte == b'{').skip(1).any(|after| {
        let inside = after.split(|byte| *byte == b'}').next().unwrap_or_default();

        inside.contains(&b',') || inside.windows(2).any(|two| two == b"..")
    })
}

/// What the redirects of the line do, and what it leaves running.
fn syntax_actions_of(line: &ShellLine<'_>) -> Actions {
    let redirects = line.segments.iter().flat_map(|segment| &segment.redirects).chain(&line.compound_redirects);
    let actions = redirects.map(redirect_actions).fold(Actions::NONE, Actions::with);

    if line.segments.iter().any(|segment| segment.join == Join::Background) {
        return actions.with(Actions::of(&[Action::ProcessControl]));
    }

    actions
}

/// What one command of a line does. A variable can change what a program does, so one that sets such a one is never
/// proven to only read.
fn classify_segment<'r>(rules: &'r Rules, segment: &Segment<'_>, depth: usize) -> SegmentClassification<'r> {
    let mut classification = match &segment.program {
        Some(program) => {
            let words: Vec<_> = std::iter::once(program).chain(&segment.arguments).map(word_of).collect();

            classify_command(rules, &words, depth)
        }
        None => SegmentClassification::without_program(),
    };

    let assignments: Vec<_> =
        segment.assignments.iter().filter(|assignment| !separates_input(segment, assignment)).collect();
    let variables = assignments.iter().filter_map(|assignment| assignment.literal());
    classification.unresolved.extend(variables.filter_map(|text| assignment::doubt_of(&text)));
    classification.unresolved.extend(segment.redirects.iter().filter_map(redirect_doubts));

    if assignments.into_iter().all(assignment::is_harmless) {
        return classification;
    }

    classification.with_only_reads(ReadOnlyProof::Unproven)
}

/// Whether the assignment only says where `read` cuts its input, as in `IFS= read -r line`.
fn separates_input(segment: &Segment<'_>, assignment: &Argument<'_>) -> bool {
    let is_read = segment.program.as_ref().and_then(Argument::literal).is_some_and(|program| *program == *b"read");
    let text = assignment.values.first().and_then(|value| value.text.as_deref());

    is_read && text.is_some_and(|text| text.starts_with(b"IFS="))
}

/// What a command does, its program first.
pub(super) fn classify_command<'r>(rules: &'r Rules, words: &[Word<'_>], depth: usize) -> SegmentClassification<'r> {
    if Limit::Depth.is_passed_by(depth) {
        return SegmentClassification::unknown_without_program(Unresolved::UnsupportedSyntax);
    }

    let Some((Some(written), arguments)) = words.split_first().filter(|(program, _)| is_written(program)) else {
        return SegmentClassification::unknown_without_program(Unresolved::UnresolvedExecutable);
    };
    let (folder, name) = folder_and_name(written);
    let program = rules.program_named(String::from_utf8_lossy(name));
    let is_named_by_path = name != &**written;
    let words = rules.without_leading_options(&program, arguments);
    let classification = Call { rules, program: &program, words: &words, is_named_by_path, depth }.classification();

    if is_named_by_path && !is_one_of(folder, &MACHINE_FOLDERS) {
        return classification.with_only_reads(ReadOnlyProof::Unproven);
    }

    classification
}

/// One program run with its arguments.
#[derive(Clone, Copy)]
pub(super) struct Call<'c, 'r, 'a> {
    /// The rules the journal ships.
    pub rules: &'r Rules,
    /// The name of the program.
    pub program: &'c str,
    /// Its arguments, without the options before its subcommand.
    pub words: &'c [Word<'a>],
    /// Whether it is named by a path, such as `./build`.
    is_named_by_path: bool,
    /// How many others it is run by.
    depth: usize,
}

impl<'r> Call<'_, 'r, '_> {
    /// What the call does.
    fn classification(&self) -> SegmentClassification<'r> {
        if self.requests_only_version() {
            return SegmentClassification::known(self.program, Actions::of(&[Action::Read]))
                .with_only_reads(ReadOnlyProof::Always);
        }

        match self.program {
            "journal" => self.unknown(Unresolved::UnknownSubcommand),
            "eval" | "source" | "." | "ksh" | "fish" => self.unknown(Unresolved::InterpretedSource),
            "sh" | "dash" => shell_call::classify(self, Dialect::Sh),
            "bash" => shell_call::classify(self, Dialect::Bash),
            "zsh" => shell_call::classify(self, Dialect::Zsh),
            "read" => self.reading_input(),
            "[" | "[[" | "test" => self.testing(),
            "find" => find::classify(self),
            "git" => git::classify(self),
            "sed" => sed::classify(self),
            _ => match self.rules.wrapper_of(self.program, self.words) {
                Some(rule) => wrapper::classify(self, rule),
                None => self.by_rules(self.words),
            },
        }
    }

    /// Whether the program only prints its version, as `python3 --version` does.
    fn requests_only_version(&self) -> bool {
        matches!(self.words, [Some(option)] if !self.is_named_by_path && **option == *b"--version")
    }

    /// What a test does: it only reads, unless bash works a word out as a sum or as the place in a list, which can hold a
    /// command: after `-v`, and around a comparison of numbers between double brackets.
    fn testing(&self) -> SegmentClassification<'r> {
        let mut texts = self.words.iter().flatten();
        let is_worked_out = texts.any(|text| {
            **text == *b"-v"
                || (self.program == "[["
                    && NUMBER_COMPARISONS.iter().any(|comparison| **text == *comparison.as_bytes()))
                || text.contains(&b'`')
                || text.windows(2).any(|two| two == b"$(")
        });
        let classification = self.by_rules(self.words);

        if is_worked_out { classification.with_only_reads(ReadOnlyProof::Unproven) } else { classification }
    }

    /// What `read` does: every file stays as it is when each variable it fills is one of the line itself.
    fn reading_input(&self) -> SegmentClassification<'r> {
        let fills_own = self
            .words
            .iter()
            .all(|word| word.as_deref().is_some_and(|text| *text == *b"-r" || assignment::is_own_variable(text)));
        let classification = self.by_rules(self.words);

        if fills_own { classification.with_only_reads(ReadOnlyProof::Always) } else { classification }
    }

    /// What the program does with these arguments, by its own rules.
    pub fn by_rules(&self, words: &[Word<'_>]) -> SegmentClassification<'r> {
        self.rules.classify_program(self.program, words)
    }

    /// What a command that the call runs does, its program first.
    pub fn classify_command(&self, words: &[Word<'_>]) -> SegmentClassification<'r> {
        classify_command(self.rules, words, self.depth + 1)
    }

    /// What a line that the call runs does; one that cannot be read whole is unknown.
    pub fn classify_line(&self, source: &[u8], dialect: Dialect) -> LineClassification<'r> {
        let source = String::from_utf8_lossy(source);
        let line = ShellLine::read(&source, dialect);

        if line.outcome == Outcome::Complete {
            return classify_line(self.rules, &line, self.depth + 1);
        }

        let unreadable = SegmentClassification::unknown_without_program(Unresolved::UnsupportedSyntax);

        LineClassification { segments: vec![unreadable], syntax_actions: Actions::NONE }
    }

    /// The call, not known for this reason.
    pub fn unknown(&self, reason: Unresolved) -> SegmentClassification<'r> {
        SegmentClassification::unknown(self.program, reason)
    }
}

/// Whether the name of a program is known before the line runs, and is not empty.
fn is_written(program: &Word<'_>) -> bool {
    program.as_deref().is_some_and(|name| !name.is_empty())
}

/// The folder a program is named in, and its name there.
pub(super) fn folder_and_name(written: &[u8]) -> (&[u8], &[u8]) {
    let path = trim_slashes(written);
    let start = path.iter().rposition(|byte| *byte == b'/').map_or(0, |slash| slash + 1);
    let (folder, name) = path.split_at_checked(start).unwrap_or((&[], path));

    (trim_slashes(folder), name)
}

/// The path without the slashes it ends with.
fn trim_slashes(mut path: &[u8]) -> &[u8] {
    while let [before @ .., b'/'] = path {
        path = before;
    }

    path
}

/// The words of a command that is only one word.
pub(super) fn only_word(text: &'static str) -> [Word<'static>; 1] {
    [Some(Cow::Borrowed(text.as_bytes()))]
}
