//! The words of a line as a shell reads them: with the variables the line sets itself filled in, and with the folder each
//! command runs in. The same as PHP finds (Domain\Core\Agents\Support\LineVariableResolver and LineFolderReader).

use std::cell::Cell;
use std::collections::{BTreeSet, HashMap};

use shell::{Argument, Segment, ShellLine, Value, ValueType};

use crate::places::from_folder;

/// The commands that give a variable a value in their arguments.
const DECLARATIONS: [&str; 5] = ["export", "readonly", "local", "declare", "typeset"];

/// The commands that move the shell to another folder.
const CHANGE_FOLDER: [&str; 2] = ["cd", "pushd"];

/// The command that goes back to the folder before a pushd.
const GO_BACK: &str = "popd";

/// The option of git that names the folder it runs in.
const GIT_FOLDER: &str = "-C";

/// The most bytes of words and folders that are worked out for one line.
pub const MOST_WORK: usize = 4 * 1024 * 1024;

/// One command of a line with everything known filled in. A word that is only known once the line runs is none.
#[derive(Debug, Default)]
pub struct Command {
    /// The program it runs.
    pub program: Option<String>,
    /// The words after the program.
    pub arguments: Vec<Option<String>>,
    /// The files it reads from and writes to.
    pub targets: Vec<Option<String>>,
    /// The folder it runs in.
    pub folder: String,
}

/// The value of each variable so far, by its name.
struct Variables<'line> {
    source: &'line [u8],
    values: HashMap<String, String>,
    /// How much of the work of one line is left.
    left: Cell<usize>,
    /// Whether the line asked for more than that.
    is_over: Cell<bool>,
}

/// The folder the shell stands in while the line runs, with those it returns to at the end of a parenthesis.
struct Place {
    folder: String,
    outside: Vec<String>,
    pushed: Vec<String>,
}

/// The commands of the line, begun in the folder. What stands after a group of commands opens before the group runs, in a
/// folder the line stood in by then: it comes as a command without a program in each of those. None for a line that
/// takes more work than one line gets.
pub fn commands_of(line: &ShellLine<'_>, start: &str) -> Option<Vec<Command>> {
    commands_knowing(line, start, &[])
}

/// The same commands, with these variables known from the start by their names and values.
pub fn commands_knowing(line: &ShellLine<'_>, start: &str, known: &[(&str, &str)]) -> Option<Vec<Command>> {
    let source = line.source.as_bytes();
    // The home folder and the current one are written the short way.
    let short = [("HOME", "~"), ("PWD", ".")];
    let values = short.iter().chain(known).map(|(name, value)| ((*name).to_owned(), (*value).to_owned()));
    let mut variables =
        Variables { source, values: values.collect(), left: Cell::new(MOST_WORK), is_over: Cell::new(false) };
    let mut place = Place { folder: start.to_owned(), outside: Vec::new(), pushed: Vec::new() };
    let mut before: Option<&Segment<'_>> = None;

    let mut commands = Vec::with_capacity(line.segments.len());
    let mut folders = vec![(0, start.to_owned())];

    for segment in &line.segments {
        place.follow_parentheses(source, before, segment);
        folders.push((segment.span.start, place.folder.clone()));

        if !variables.takes(place.folder.len()) {
            return None;
        }

        let command = Command { folder: place.folder.clone(), ..variables.resolve(segment) };

        place.follow(&command);
        commands.extend(split_at_git_folder(command));
        before = Some(segment);
    }

    for redirect in &line.compound_redirects {
        let stood_in = folders.iter().filter(|(at, _)| *at < redirect.span.start).map(|(_, folder)| folder);
        let stood_in: BTreeSet<_> = stood_in.collect();

        if !variables.takes(stood_in.iter().map(|folder| folder.len() + 1).sum()) {
            return None;
        }

        commands.extend(stood_in.into_iter().map(|folder| Command {
            targets: vec![variables.text_of(&redirect.target)],
            folder: folder.clone(),
            ..Command::default()
        }));
    }

    (!variables.is_over.get()).then_some(commands)
}

/// A git with -C as two commands: what stands after that folder runs in it.
fn split_at_git_folder(mut command: Command) -> Vec<Command> {
    let is_git = command.program.as_deref() == Some("git");
    let place = command.arguments.iter().position(|word| word.as_deref() == Some(GIT_FOLDER));
    let named = place.and_then(|place| Some((place, command.arguments.get(place + 1)?.clone()?)));

    let Some((place, folder)) = named.filter(|_| is_git) else {
        return vec![command];
    };

    let rest = command.arguments.split_off(place + 2);
    let inside = Command {
        program: command.program.clone(),
        arguments: rest,
        targets: Vec::new(),
        folder: from_folder(&folder, &command.folder),
    };

    vec![command, inside]
}

impl Variables<'_> {
    /// Takes this much of the work left; no once the line asked for more than one line gets.
    fn takes(&self, work: usize) -> bool {
        match self.left.get().checked_sub(work) {
            Some(left) => self.left.set(left),
            None => self.is_over.set(true),
        }

        !self.is_over.get()
    }

    /// The command with the values known before it, after which its own assignments count for the commands behind it.
    fn resolve(&mut self, segment: &Segment<'_>) -> Command {
        let assigned: Vec<_> = segment.assignments.iter().map(|argument| self.text_of(argument)).collect();
        let command = Command {
            program: segment.program.as_ref().and_then(|program| self.text_of(program)),
            arguments: segment.arguments.iter().flat_map(|argument| self.words_of(argument)).collect(),
            targets: segment.redirects.iter().map(|redirect| self.text_of(&redirect.target)).collect(),
            folder: String::new(),
        };

        if segment.program.is_none() {
            self.assign(&segment.assignments, assigned);
        } else if command.program.as_deref().is_some_and(|name| DECLARATIONS.contains(&name)) {
            let declared = segment.arguments.iter().map(|argument| self.text_of(argument)).collect();

            self.assign(&segment.arguments, declared);
        }

        command
    }

    /// Keeps the value of each assignment, and forgets that of a variable whose new value is not written out.
    fn assign(&mut self, written: &[Argument<'_>], values: Vec<Option<String>>) {
        for (argument, value) in written.iter().zip(values) {
            let text = String::from_utf8_lossy(argument.span.slice(self.source));
            let Some((name, _)) = text.split_once('=') else {
                continue;
            };

            match value.as_deref().and_then(|value| value.split_once('=')) {
                Some((_, value)) => self.values.insert(name.to_owned(), value.to_owned()),
                None => self.values.remove(name),
            };
        }
    }

    /// The words the argument stands for: a variable without quotes is split at its spaces, as a shell does.
    fn words_of(&self, argument: &Argument<'_>) -> Vec<Option<String>> {
        let text = self.text_of(argument);
        let is_variable_alone = matches!(&*argument.values, [value] if value.value_type == ValueType::Parameter);

        match text {
            Some(text) if is_variable_alone && !text.trim().is_empty() => {
                text.split_whitespace().map(|word| Some(word.to_owned())).collect()
            }
            text => vec![text],
        }
    }

    /// The text of the argument; none when a piece of it is only known once the line runs.
    fn text_of(&self, argument: &Argument<'_>) -> Option<String> {
        let mut text = Vec::new();

        self.push(&argument.values, &mut text)?;

        Some(String::from_utf8_lossy(&text).into_owned())
    }

    fn push(&self, values: &[Value<'_>], text: &mut Vec<u8>) -> Option<()> {
        for value in values {
            match value.value_type {
                ValueType::DoubleQuoted => self.push(&value.values, text)?,
                ValueType::Parameter => {
                    let written = String::from_utf8_lossy(value.span.slice(self.source));
                    let name = written.trim_matches(['$', '{', '}']);

                    let value = self.values.get(name)?;

                    if !self.takes(value.len()) {
                        return None;
                    }

                    text.extend_from_slice(value.as_bytes());
                }
                ValueType::Literal | ValueType::Escape | ValueType::SingleQuoted => {
                    text.extend_from_slice(value.text.as_deref().unwrap_or_default());
                }
                _ => return None,
            }
        }

        Some(())
    }
}

impl Place {
    /// Keeps the folder at each parenthesis that opens before the command, and returns to it where that one closes. A
    /// command inside another, as between `$(` and `)`, counts from the start of the outer one.
    fn follow_parentheses(&mut self, source: &[u8], before: Option<&Segment<'_>>, segment: &Segment<'_>) {
        let start = segment.span.start;
        let from = before.map_or(0, |other| if other.span.end > start { other.span.start } else { other.span.end });

        for sign in source.get(from..start).unwrap_or_default() {
            match sign {
                b'(' => self.outside.push(self.folder.clone()),
                b')' => {
                    if let Some(folder) = self.outside.pop() {
                        self.folder = folder;
                    }
                }
                _ => {}
            }
        }
    }

    /// Moves to the folder a `cd` or `pushd` names, and back at a `popd`; any other command leaves the shell where it
    /// stands.
    fn follow(&mut self, command: &Command) {
        let program = command.program.as_deref();

        if program == Some(GO_BACK) {
            if let Some(folder) = self.pushed.pop() {
                self.folder = folder;
            }

            return;
        }

        if !program.is_some_and(|program| CHANGE_FOLDER.contains(&program)) {
            return;
        }

        if program == Some("pushd") {
            self.pushed.push(self.folder.clone());
        }

        let is_option = |word: &&Option<String>| word.as_deref().is_some_and(|word| word.starts_with('-'));

        // One without a folder, or with one that is only known when it runs, moves nowhere that can be told here.
        if let Some(Some(target)) = command.arguments.iter().find(|word| !is_option(word)) {
            self.folder = from_folder(target, &self.folder);
        }
    }
}
