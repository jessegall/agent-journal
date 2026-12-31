//! Compares commands written in a tool with the refused commands on its card.

use std::collections::HashMap;

use serde::Deserialize;
use shell::{Argument, Dialect, Outcome, Rules, Segment, ShellLine};

use crate::plain_line::is_plain;
use crate::push::{Push, push_to};
use crate::shared::Shared;

/// What stands after the reason of a push that names no branch.
const NAME_THE_BRANCH: &str = "This line does not name the branch it pushes: name it, as in git push origin my-branch.";

/// The refusal of a line with a command inside it that cannot be read.
pub(crate) const WRITE_IT_OUT: &str =
    "The Journal could not read the command that a shell in this line runs. Write that command out in full.";

#[cfg(test)]
tokio::task_local! {
    pub(crate) static READS: std::cell::Cell<usize>;
}

/// How deep a shell inside a shell is still read.
const MAX_SHELLS: usize = 3;

#[derive(Debug, Deserialize)]
#[serde(rename_all = "camelCase")]
pub(crate) struct RefusedCommand {
    program: String,
    words: Vec<String>,
    reason: String,
    option: Option<String>,
    option_value: Option<String>,
    operand_contains: Option<String>,
    #[serde(default)]
    key: Option<String>,
    #[serde(default)]
    shared: Option<Shared>,
    /// Options after the first word that let the command through, such as `-c`.
    #[serde(default)]
    unless_options: Vec<String>,
}

pub(crate) struct WrittenCommand {
    program: String,
    arguments: Vec<Option<String>>,
    operands: Vec<Option<String>>,
    options: Vec<(String, Option<String>)>,
}

/// Why a line is refused, with what its rule gave.
pub(crate) struct Refused {
    pub(crate) text: String,
    pub(crate) key: Option<String>,
    pub(crate) shared: Option<Shared>,
}

/// The commands a line runs, and whether a shell in it runs something that could not be read.
#[derive(Default)]
pub(crate) struct WrittenLine {
    commands: Vec<WrittenCommand>,
    /// The texts of the parts that could not be read whole.
    left_unread: Vec<String>,
    is_partly_unread: bool,
    /// Whether the line does nothing besides running its commands.
    is_plain: bool,
}

impl WrittenLine {
    /// Why the rules refuse the line; nothing for one they let through.
    pub(crate) fn refusals(&self, rules: &[RefusedCommand]) -> Vec<Refused> {
        let refusal = |rule: &RefusedCommand| {
            self.commands.iter().find_map(|command| rule.refusal_of(command)).map(|text| Refused {
                text,
                key: rule.key.clone(),
                shared: rule.shared.clone(),
            })
        };
        let mut refusals: Vec<_> = rules.iter().filter_map(refusal).collect();

        // Of a line that is not read whole, only one that names a program of a rule has to be written out.
        let is_named = rules.iter().any(|rule| self.left_unread.iter().any(|text| names(text, &rule.program)));

        if (self.is_partly_unread || is_named) && !rules.is_empty() {
            refusals.push(Refused { text: WRITE_IT_OUT.to_owned(), key: None, shared: None });
        }

        refusals
    }

    /// Whether the line does nothing but run commands that each begin as one of the allowed ones does.
    pub(crate) fn keeps_to(&self, allowed: &[String]) -> bool {
        self.is_plain
            && !self.is_partly_unread
            && !self.commands.is_empty()
            && self.commands.iter().all(|command| allowed.iter().any(|words| command.begins_as(words)))
    }
}

impl WrittenCommand {
    /// Whether it is the program of the words, with the rest of them as its first operands.
    fn begins_as(&self, words: &str) -> bool {
        let mut words = words.split(' ');

        words.next() == Some(self.program.as_str())
            && words.enumerate().all(|(place, word)| self.operands.get(place).and_then(Option::as_deref) == Some(word))
    }
}

impl RefusedCommand {
    /// Whether a trigger made the rule.
    pub(crate) fn is_keyed(&self) -> bool {
        self.key.is_some()
    }

    /// The reason to refuse the command; none when the rule lets it through.
    fn refusal_of(&self, command: &WrittenCommand) -> Option<String> {
        // A Mac runs a program in any capitals.
        if !self.program.eq_ignore_ascii_case(&command.program) || self.is_exempted(command) {
            return None;
        }

        if let ("git", [push, remote, branch]) = (self.program.as_str(), self.words.as_slice())
            && push == "push"
        {
            return match push_to(&command.arguments, remote, branch).filter(|_| self.has_option(command))? {
                Push::Elsewhere => None,
                Push::Writes => Some(self.reason.clone()),
                Push::Unnamed => Some(format!("{} {NAME_THE_BRANCH}", self.reason)),
            };
        }

        self.matches(command).then(|| self.reason.clone())
    }

    /// Whether an option the rule lets through stands after the last writing of its first word and before `--`: alone, or with its value
    /// joined to it, as `-cname` and `--create=name`.
    fn is_exempted(&self, command: &WrittenCommand) -> bool {
        let words = || command.arguments.iter().map(|word| word.as_deref().unwrap_or_default());
        let start = match self.words.first().map(String::as_str) {
            None | Some("*") => Some(0),
            Some(first) => words().enumerate().filter(|(_, word)| *word == first).map(|(at, _)| at).next_back(),
        };

        start.is_some_and(|start| {
            words()
                .skip(start)
                .take_while(|word| *word != "--")
                .any(|word| self.unless_options.iter().any(|option| is_writing_of(option, word)))
        })
    }

    fn has_option(&self, command: &WrittenCommand) -> bool {
        self.option.as_deref().is_none_or(|name| {
            command.options.iter().any(|(option, value)| {
                option == name && self.option_value.as_deref().is_none_or(|expected| value.as_deref() == Some(expected))
            })
        })
    }

    fn matches(&self, command: &WrittenCommand) -> bool {
        if self.words.len() > command.operands.len() {
            return false;
        }

        let operands_match = self
            .words
            .iter()
            .zip(&command.operands)
            .all(|(expected, given)| given.as_deref().is_some_and(|word| expected == "*" || expected == word));
        let paths_match = self.operand_contains.as_deref().is_none_or(|piece| {
            command.operands.get(self.words.len()).and_then(Option::as_deref).is_some_and(|path| path.contains(piece))
        });

        operands_match && paths_match && self.has_option(command)
    }
}

/// Whether the word writes the option, alone or with its value joined to it.
fn is_writing_of(option: &str, word: &str) -> bool {
    match word.strip_prefix(option) {
        Some(rest) => !option.starts_with("--") || rest.is_empty() || rest.starts_with('='),
        None => false,
    }
}

/// Each written command, with the commands of literal shell arguments and wrappers included.
pub(crate) fn written_commands(source: &str, rules: &Rules) -> WrittenLine {
    #[cfg(test)]
    let _ = READS.try_with(|count| count.set(count.get() + 1));

    let mut found = WrittenLine::default();
    collect(source, rules, 0, &mut found);
    found
}

fn collect(source: &str, rules: &Rules, depth: usize, found: &mut WrittenLine) {
    let line = ShellLine::read(source, Dialect::Bash);
    let through =
        (line.outcome == Outcome::Unsupported).then(|| ShellLine::read_through(source, Dialect::Bash)).flatten();

    // The line of the tool itself is judged by the commands that can be read; one inside it has to be read whole.
    found.is_partly_unread |= depth > 0 && line.outcome != Outcome::Complete && through.is_none();
    // A line of which nothing is read at all shows none of its commands.
    found.is_partly_unread |= matches!(line.outcome, Outcome::Invalid | Outcome::LimitExceeded);

    if line.outcome == Outcome::Unsupported && through.is_none() {
        found.left_unread.push(source.to_owned());
    }

    if depth == 0 {
        found.is_plain = is_plain(&line, rules);
    }

    let mut named = HashMap::new();

    for segment in &through.as_ref().unwrap_or(&line).segments {
        note_variables(segment, &mut named);

        let Some(behind) = rules.command_behind(segment) else {
            // A program kept in a variable the line itself set, as in `G=git; $G push`.
            if let Some(program) = segment.program.as_ref().and_then(|program| value_of(program, source, &named)) {
                let arguments = segment.arguments.iter().map(written_word).collect();

                inspect(basename(&program), arguments, rules, depth, found);
            }

            continue;
        };
        let mut words = segment.program.iter().chain(&segment.arguments).skip(behind.start);
        let Some(program) = words.next().and_then(Argument::literal) else { continue };
        let program = String::from_utf8_lossy(&program);
        let arguments: Vec<_> =
            words.map(|argument| argument.literal().map(|word| String::from_utf8_lossy(&word).into_owned())).collect();

        let name = basename(&program);

        if is_shell(name) && is_piped_into(source, segment.span.start) && reads_its_input(&arguments) {
            found.is_partly_unread = true;
        }

        inspect(name, arguments, rules, depth, found);
    }
}

/// The variables the command sets to a word written out, for the commands behind it.
fn note_variables(segment: &Segment<'_>, named: &mut HashMap<String, String>) {
    if segment.program.is_some() {
        return;
    }

    for assignment in &segment.assignments {
        let Some(text) = assignment.literal() else { continue };

        if let Some((name, value)) = String::from_utf8_lossy(&text).split_once('=') {
            named.insert(name.to_owned(), value.to_owned());
        }
    }
}

/// The value of a word that is one such variable alone; none for any other word.
fn value_of(word: &Argument<'_>, source: &str, named: &HashMap<String, String>) -> Option<String> {
    let [value] = &*word.values else { return None };
    let written = String::from_utf8_lossy(value.span.slice(source.as_bytes()));

    named.get(written.strip_prefix('$')?.trim_matches(['{', '}'])).cloned()
}

fn written_word(argument: &Argument<'_>) -> Option<String> {
    argument.literal().map(|word| String::from_utf8_lossy(&word).into_owned())
}

fn inspect(program: &str, arguments: Vec<Option<String>>, rules: &Rules, depth: usize, found: &mut WrittenLine) {
    if program == "eval" {
        // It runs its words joined into one line.
        match arguments.iter().cloned().collect::<Option<Vec<_>>>() {
            Some(words) if depth < MAX_SHELLS => collect(&words.join(" "), rules, depth + 1, found),
            _ => found.is_partly_unread = true,
        }
    }

    if is_shell(program) {
        match shell_source(&arguments) {
            Some(Some(source)) if depth < MAX_SHELLS => collect(source, rules, depth + 1, found),
            Some(_) => found.is_partly_unread = true,
            None => {}
        }
    }

    found.commands.push(WrittenCommand::from_words(program.to_owned(), arguments, rules));
}

fn is_shell(program: &str) -> bool {
    matches!(program, "sh" | "bash" | "dash" | "zsh")
}

/// Whether a pipe leads into the command that starts there.
fn is_piped_into(source: &str, start: usize) -> bool {
    let before = source.get(..start).unwrap_or_default().trim_end();

    before.ends_with("|&") || (before.ends_with('|') && !before.ends_with("||"))
}

/// Whether a shell takes the line it runs from its input: it is given neither a line nor a script, or is told to.
fn reads_its_input(arguments: &[Option<String>]) -> bool {
    let mut arguments = arguments.iter();

    while let Some(argument) = arguments.next() {
        match argument.as_deref() {
            Some("-" | "--") => {}
            Some("--rcfile" | "--init-file") => {
                arguments.next();
            }
            Some(long) if long.starts_with("--") => {}
            Some(flags) if flags.len() > 1 && (flags.starts_with('-') || flags.starts_with('+')) => {
                if flags.contains('c') {
                    return false;
                }

                if flags.starts_with('-') && flags.contains('s') {
                    return true;
                }

                if flags.ends_with(['o', 'O']) {
                    arguments.next();
                }
            }
            operand => return operand == Some("/dev/stdin"),
        }
    }

    true
}

/// Whether a word of the text is the program, with or without its folder, in any capitals.
fn names(text: &str, program: &str) -> bool {
    text.split(|sign: char| !(sign.is_alphanumeric() || "_-./".contains(sign)))
        .any(|word| basename(word).eq_ignore_ascii_case(program))
}

fn basename(path: &str) -> &str {
    path.rsplit('/').next().unwrap_or(path)
}

/// The line a shell is given with `-c`: none without it, and none inside when its text is only known as it runs.
fn shell_source(arguments: &[Option<String>]) -> Option<Option<&str>> {
    let mut arguments = arguments.iter();
    let mut takes_line = false;

    while let Some(argument) = arguments.next() {
        match argument.as_deref() {
            Some("--") => return takes_line.then(|| arguments.next().and_then(Option::as_deref)),
            Some("--rcfile" | "--init-file") => {
                arguments.next();
            }
            Some(long) if long.starts_with("--") => {}
            None if !takes_line => {}
            Some(flags) if flags.len() > 1 && (flags.starts_with('-') || flags.starts_with('+')) => {
                takes_line |= flags.starts_with('-') && flags.contains('c');

                if flags.ends_with(['o', 'O']) {
                    arguments.next();
                }
            }
            word => return takes_line.then_some(word),
        }
    }

    None
}

impl WrittenCommand {
    fn from_words(program: String, arguments: Vec<Option<String>>, rules: &Rules) -> Self {
        let written = arguments.clone();
        let mut options = Vec::new();
        let mut operands = Vec::new();
        let mut arguments = arguments.into_iter();
        let mut reads_options = true;
        // The operands written out so far, up to the first that is not.
        let mut prefix: Vec<String> = Vec::new();

        while let Some(argument) = arguments.next() {
            match argument.as_deref() {
                Some("--") if reads_options => reads_options = false,
                Some(flag) if reads_options && flag.starts_with('-') && flag.len() > 1 => {
                    let (name, value) = split_option(&program, &prefix, flag);
                    let separate = value.is_none() && rules.option_width(&program, &prefix, flag) == 2;
                    let value = if separate { arguments.next().flatten() } else { value.map(str::to_owned) };
                    options.push((name.to_owned(), value));
                }
                _ => {
                    if prefix.len() == operands.len() {
                        prefix.extend(argument.clone());
                    }

                    operands.push(argument);
                }
            }
        }

        Self { program, arguments: written, operands, options }
    }
}

fn split_option<'a>(program: &str, operands: &[String], flag: &'a str) -> (&'a str, Option<&'a str>) {
    let (name, value) = flag.split_once('=').map_or((flag, None), |(name, value)| (name, Some(value)));

    if program == "gh" && operands.first().is_some_and(|word| word == "api") {
        return match name {
            "-X" => ("--method", value),
            "-f" => ("--raw-field", value),
            "-F" => ("--field", value),
            _ => match name.strip_prefix("-X").filter(|value| !value.is_empty()) {
                Some(value) => ("--method", Some(value)),
                None => (name, value),
            },
        };
    }

    (name, value)
}
