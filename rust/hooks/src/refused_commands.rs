//! Compares commands written in a tool with the refused commands on its card.

use serde::Deserialize;
use shell::{Argument, Dialect, Outcome, Rules, ShellLine};

use crate::push::{Push, push_to};

/// What stands after the reason of a push that names no branch.
const NAME_THE_BRANCH: &str = "This line does not name the branch it pushes: name it, as in git push origin my-branch.";

/// The refusal of a line with a command inside it that cannot be read.
const WRITE_IT_OUT: &str =
    "The Journal could not read the command that a shell in this line runs. Write that command out in full.";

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
}

pub(crate) struct WrittenCommand {
    program: String,
    arguments: Vec<Option<String>>,
    operands: Vec<Option<String>>,
    options: Vec<(String, Option<String>)>,
}

/// The commands a line runs, and whether a shell in it runs something that could not be read.
#[derive(Default)]
pub(crate) struct WrittenLine {
    commands: Vec<WrittenCommand>,
    is_partly_unread: bool,
}

impl WrittenLine {
    /// Why the rules refuse the line; nothing for one they let through.
    pub(crate) fn refusals(&self, rules: &[RefusedCommand]) -> Vec<String> {
        let mut refusals: Vec<String> =
            rules.iter().filter_map(|rule| self.commands.iter().find_map(|command| rule.refusal_of(command))).collect();

        if self.is_partly_unread && !rules.is_empty() {
            refusals.push(WRITE_IT_OUT.to_owned());
        }

        refusals
    }
}

impl RefusedCommand {
    /// The reason to refuse the command; none when the rule lets it through.
    fn refusal_of(&self, command: &WrittenCommand) -> Option<String> {
        if self.program != command.program {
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

/// Each written command, with the commands of literal shell arguments and wrappers included.
pub(crate) fn written_commands(source: &str, rules: &Rules) -> WrittenLine {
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

    for segment in &through.as_ref().unwrap_or(&line).segments {
        let Some(behind) = rules.command_behind(segment) else { continue };
        let mut words = segment.program.iter().chain(&segment.arguments).skip(behind.start);
        let Some(program) = words.next().and_then(Argument::literal) else { continue };
        let program = String::from_utf8_lossy(&program);
        let arguments =
            words.map(|argument| argument.literal().map(|word| String::from_utf8_lossy(&word).into_owned())).collect();

        inspect(basename(&program), arguments, rules, depth, found);
    }
}

fn inspect(program: &str, arguments: Vec<Option<String>>, rules: &Rules, depth: usize, found: &mut WrittenLine) {
    if matches!(program, "sh" | "bash" | "dash" | "zsh") {
        match shell_source(&arguments) {
            Some(Some(source)) if depth < MAX_SHELLS => collect(source, rules, depth + 1, found),
            Some(_) => found.is_partly_unread = true,
            None => {}
        }
    }

    found.commands.push(WrittenCommand::from_words(program.to_owned(), arguments, rules));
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

        while let Some(argument) = arguments.next() {
            match argument.as_deref() {
                Some("--") if reads_options => reads_options = false,
                Some(flag) if reads_options && flag.starts_with('-') && flag.len() > 1 => {
                    let prefix: Vec<_> = operands.iter().map_while(|word: &Option<String>| word.clone()).collect();
                    let (name, value) = split_option(&program, &prefix, flag);
                    let separate = value.is_none() && rules.option_width(&program, &prefix, flag) == 2;
                    let value = if separate { arguments.next().flatten() } else { value.map(str::to_owned) };
                    options.push((name.to_owned(), value));
                }
                _ => operands.push(argument),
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
