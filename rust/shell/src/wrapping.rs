//! Puts the program that follows a command before each command of a line, and leaves the rest as it was written.

use crate::classifying::is_one_of;
use crate::{Argument, Join, Outcome, Segment, ShellLine};

/// The program in every image of an agent that follows one command: when it starts, what it takes and how it ends.
pub(crate) const WRAPPER: &str = "journal-command-executor";

/// What makes the wrapper start a command in a session of its own, so it goes on when the line has ended.
const DETACH_OPTION: &str = "--detach";

/// The variable that names the line to the wrapper: the id of its first command and the process of its shell.
const LINE_VARIABLE: &str = "JOURNAL_LINE";

/// The variable that names the secrets of the line, so the wrapper masks their values in what a command prints.
const SECRETS_VARIABLE: &str = "JOURNAL_LINE_SECRETS";

/// The variable of a command whose output goes to the next one, which gets it unmasked.
const PIPED_VARIABLE: &str = "JOURNAL_LINE_PIPED";

/// The variable of a command that gets its arguments as they are, also the token of a secret.
const LITERAL_VARIABLE: &str = "JOURNAL_LINE_LITERAL";

/// The script that notes the id of a line that has one for all of it, where the machine has that script.
const MARK_SCRIPT: &str = "\"${JOURNAL_BUNDLE:-/usr/local/share/journal}/lib/mark-line.sh\"";

/// Programs the shell runs itself. Behind the wrapper they would run in a process of their own, and change nothing.
const SHELL_BUILT_INS: &[&str] = &[
    ".",
    ":",
    "alias",
    "bg",
    "break",
    "builtin",
    "cd",
    "command",
    "continue",
    "coproc",
    "declare",
    "dirs",
    "disown",
    "enable",
    "eval",
    "exec",
    "exit",
    "export",
    "fg",
    "getopts",
    "hash",
    "jobs",
    "kill",
    "let",
    "local",
    "mapfile",
    "noglob",
    "popd",
    "pushd",
    "read",
    "readarray",
    "readonly",
    "return",
    "set",
    "setopt",
    "shift",
    "shopt",
    "source",
    "time",
    "times",
    "trap",
    "type",
    "typeset",
    "ulimit",
    "umask",
    "unalias",
    "unset",
    "unsetopt",
    "wait",
];

/// The built-ins that start the programs they are given, which then run without the wrapper.
const STARTING_BUILT_INS: &[&str] =
    &[".", "builtin", "command", "coproc", "eval", "exec", "noglob", "source", "time", "trap"];

/// The length of an id in a token.
const ID_LENGTH: usize = 26;

/// How a line is wrapped.
#[derive(Clone, Copy, Debug)]
pub struct Wrapping<'t> {
    /// The sorts of tokens whose value the wrapper can fill in, such as `secret`.
    pub token_types: &'t [&'t str],
    /// Whether it fills them in, or leaves them as they are.
    pub fills_tokens: bool,
    /// Whether a line that starts programs without the wrapper, such as a loop, gets one id for all of it.
    pub marks_line: bool,
}

/// A line with the wrapper before each command.
#[derive(Clone, Debug, PartialEq, Eq)]
pub struct WrappedLine {
    /// The line to run.
    pub source: String,
    /// The commands that the wrapper follows.
    pub segments: Vec<WrappedSegment>,
}

/// A command that the wrapper follows.
#[derive(Clone, Debug, PartialEq, Eq)]
pub struct WrappedSegment {
    /// The id under which it is followed.
    pub id: String,
    /// The command as it was written.
    pub text: String,
}

impl Wrapping<'_> {
    /// The line with the wrapper before each program it writes out; one that could not be read whole stays as it is.
    pub fn wrap(&self, line: &ShellLine<'_>, mut next_id: impl FnMut() -> String) -> WrappedLine {
        let wrappable: Vec<_> = if line.outcome == Outcome::Complete {
            line.segments.iter().filter_map(|segment| Some((segment, wrappable_program(segment)?))).collect()
        } else {
            Vec::new()
        };

        let texts = wrappable.iter().map(|(segment, _)| line.text_of(segment));
        let mut segments: Vec<_> = texts.map(|text| WrappedSegment { id: next_id(), text: text_from(text) }).collect();
        let mut source = self.rewrite(line.source, &wrappable, &segments);

        if self.marks_line && starts_outside_wrapper(line) {
            let mark = WrappedSegment { id: next_id(), text: line.source.to_owned() };
            source = format!("export JOURNAL_SEGMENT={}; [ ! -r {MARK_SCRIPT} ] || . {MARK_SCRIPT}; {source}", mark.id);
            segments.push(mark);
        }

        WrappedLine { source, segments }
    }

    /// The tokens in the line that the wrapper cannot fill in, as they stand outside the arguments of a program it runs.
    pub fn unfilled_tokens_of(&self, line: &ShellLine<'_>) -> Vec<String> {
        let mut left = line.source.as_bytes().to_vec();

        if line.outcome == Outcome::Complete {
            let wrappable = line.segments.iter().filter(|segment| wrappable_program(segment).is_some());

            for argument in wrappable.flat_map(|segment| &segment.arguments) {
                if let Some(text) = left.get_mut(argument.span.start..argument.span.end) {
                    text.fill(b' ');
                }
            }
        }

        self.token_names_in(&left).into_iter().map(|name| format!("[[{name}]]")).collect()
    }

    /// Whether the line holds a token.
    pub fn has_tokens(&self, line: &ShellLine<'_>) -> bool {
        !self.token_names_in(line.source.as_bytes()).is_empty()
    }

    /// The line with the wrapper and an id before each of these programs, wherever it stands.
    fn rewrite(
        &self,
        source: &str,
        wrappable: &[(&Segment<'_>, &Argument<'_>)],
        segments: &[WrappedSegment],
    ) -> String {
        let Some(first) = segments.first() else {
            return source.to_owned();
        };
        let token_words = self.token_words_for(source);
        let mut prefixes: Vec<_> = wrappable
            .iter()
            .zip(segments)
            .map(|((segment, program), wrapped)| {
                let words = prefix_of(segment, &wrapped.id, token_words.as_deref());

                (program.span.start, format!("{LINE_VARIABLE}={}.$$ {words} ", first.id))
            })
            .collect();

        // A program can stand after the commands that its variables run, as in `A=$(date) make`.
        prefixes.sort_by_key(|(position, _)| *position);

        let mut rewritten = Vec::with_capacity(source.len() * 2);
        let mut written = 0;

        for (position, prefix) in prefixes {
            rewritten.extend_from_slice(source.as_bytes().get(written..position).unwrap_or_default());
            rewritten.extend_from_slice(prefix.as_bytes());
            written = position;
        }

        rewritten.extend_from_slice(source.as_bytes().get(written..).unwrap_or_default());

        text_from(&rewritten)
    }

    /// What tells the wrapper what to do with tokens; none for a line without any that are filled in.
    fn token_words_for(&self, source: &str) -> Option<String> {
        if !self.fills_tokens {
            return Some(format!("{LITERAL_VARIABLE}=yes"));
        }

        let names = self.token_names_in(source.as_bytes());

        (!names.is_empty()).then(|| format!("{SECRETS_VARIABLE}='{}'", names.join(" ")))
    }

    /// What stands in each token of the text, its sort with an id, each once.
    fn token_names_in(&self, text: &[u8]) -> Vec<String> {
        let mut names = Vec::new();

        for token_type in self.token_types {
            let start = format!("[[{token_type}:");
            let mut rest = text;

            while let Some(position) = rest.windows(start.len()).position(|window| window == start.as_bytes()) {
                rest = rest.get(position + start.len()..).unwrap_or_default();

                if let Some(id) = id_of_token(rest) {
                    let name = format!("{token_type}:{id}");

                    if !names.contains(&name) {
                        names.push(name);
                    }
                }
            }
        }

        names
    }
}

/// What stands before a program: what the wrapper does with tokens, the wrapper itself, and the id.
fn prefix_of(segment: &Segment<'_>, id: &str, token_words: Option<&str>) -> String {
    let mut words = Vec::from_iter(token_words);
    let piped = format!("{PIPED_VARIABLE}=yes");

    if token_words.is_some() && matches!(segment.join, Join::Pipe | Join::PipeWithErrors) {
        words.push(&piped);
    }

    words.push(WRAPPER);

    if segment.join == Join::Background {
        words.push(DETACH_OPTION);
    }

    words.push(id);

    words.join(" ")
}

/// The program of a command when the wrapper can run it: one that is written out and that the shell does not run itself.
fn wrappable_program<'s, 'a>(segment: &'s Segment<'a>) -> Option<&'s Argument<'a>> {
    let program = segment.program.as_ref()?;
    let name = program.literal()?;

    (!name.is_empty() && !is_one_of(&name, SHELL_BUILT_INS)).then_some(program)
}

/// Whether the line can start a program without the wrapper: it was not read whole, or the shell starts one.
fn starts_outside_wrapper(line: &ShellLine<'_>) -> bool {
    line.outcome != Outcome::Complete || line.segments.iter().any(is_started_by_shell)
}

/// Whether the shell itself starts what the command runs: its program is in a variable, or given to a built-in.
fn is_started_by_shell(segment: &Segment<'_>) -> bool {
    segment
        .program
        .as_ref()
        .is_some_and(|program| program.literal().is_none_or(|name| is_one_of(&name, STARTING_BUILT_INS)))
}

/// The id at the start of the text when a token ends right after it.
fn id_of_token(text: &[u8]) -> Option<&str> {
    let (id, after) = text.split_at_checked(ID_LENGTH)?;
    let is_id = id.iter().all(|byte| byte.is_ascii_digit() || byte.is_ascii_lowercase());

    if is_id && after.starts_with(b"]]") { std::str::from_utf8(id).ok() } else { None }
}

/// The bytes as text.
fn text_from(bytes: &[u8]) -> String {
    String::from_utf8_lossy(bytes).into_owned()
}
