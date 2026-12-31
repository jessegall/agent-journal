//! Which files a line changes, as far as that can be told before it runs. What it writes in a temporary folder does not
//! count.

use std::collections::BTreeSet;

use shell::{
    Action, Actions, Dialect, LearnedShapes, LineClassification, Outcome, Rules, Segment, SegmentClassification,
    ShellLine, Unresolved,
};

use crate::places::{from_folder, is_in};
use crate::requests::{is_changing_request, is_discarding_request, is_own_form};
use crate::shape_line::is_as_written;
use crate::words::{Command, commands_knowing};

/// What changes a file.
const CHANGES: [Action; 5] = [Action::Write, Action::Edit, Action::Delete, Action::PackageInstall, Action::Build];

/// The sorts of command that change files they do not name, such as those of another branch.
const NAMES_NONE: [Action; 3] = [Action::VersionControl, Action::PackageInstall, Action::Build];

/// What a line does whose changes can be told from the files it names.
const TOLD_BY_NAME: Actions =
    Actions::of(&[Action::Read, Action::VersionControl, Action::Write, Action::Edit, Action::Delete]);

/// How the folder for temporary files of an agent stands in a line, and as a path here.
const TEMPORARY_VARIABLE: (&str, &str) = ("TMPDIR", "/$TMPDIR");

/// The folders for files that are needed only for a moment.
const TEMPORARY_FOLDERS: [&str; 5] =
    [TEMPORARY_VARIABLE.1, "/tmp", "/private/tmp", "/var/folders", "/private/var/folders"];

/// The folders for temporary files an agent has to itself in a container, and shares with others on a user's machine.
const SHARED_TEMPORARY: [&str; 2] = ["/tmp", "/private/tmp"];

/// What a command writes to that is no file.
const NO_FILES: [&str; 3] = ["/dev/null", "/dev/stdout", "/dev/stderr"];

/// The programs whose words may be addresses without saying so.
const FETCHES: [&str; 2] = ["curl", "wget"];

/// What makes a word an address, which is no path wherever the command stands.
const ADDRESS: &str = "://";

/// Where the journal keeps such folders for its agents, below a home folder.
const JOURNAL_TEMPORARY: &str = "/.local/share/journal/tmp/";

/// The program that copies: it changes only what its last word names.
const COPIES: &str = "cp";

/// The program that makes a temporary file without being told where.
const MAKES_TEMPORARY: &str = "mktemp";

/// The most files of one line that are followed, as many as one report holds.
const NAMED_MOST: usize = 32;

/// What a line does to the files that stay.
#[derive(Clone, Copy, Debug, Default, PartialEq, Eq)]
pub enum Changes {
    /// It leaves them as they are.
    #[default]
    None,
    /// Nothing says that it changes one, but it runs something of which that cannot be told.
    Untold,
    /// It changes one, or cannot be taken apart.
    Some,
}

/// Where a line runs, which decides what it may change without changing the files of a project.
#[derive(Clone, Copy, Debug, Default, PartialEq, Eq)]
pub enum RunsOn {
    /// A user's machine, where an agent that only reads works in the user's folder.
    #[default]
    Machine,
    /// The agent's own container, where its copy of the project cannot be written.
    Container,
}

impl Changes {
    /// What the line does to them.
    pub fn of(
        rules: &Rules,
        line: &ShellLine<'_>,
        does: &LineClassification<'_>,
        learned: &LearnedShapes,
        runs_on: RunsOn,
    ) -> Self {
        let sends = sends_of(rules, line, runs_on);

        if sends.contains(&Send::Refused) {
            return Self::Some;
        }

        if rules.proves_reading(line, does, Dialect::Bash) {
            return Self::None;
        }

        if line.outcome == Outcome::Complete {
            return Self::of_commands(rules, line, does, &sends, runs_on);
        }

        ShellLine::read_through(line.source, Dialect::Bash).map_or(Self::Some, |whole| {
            let does = learned.complete(&whole, rules.classify(&whole));
            let sends = sends_of(rules, &whole, runs_on);

            if sends.contains(&Send::Refused) {
                return Self::Some;
            }

            // A line that is not read whole has none of the shapes that are free.
            Self::of_commands(rules, &whole, &does, &[], runs_on)
        })
    }

    fn of_commands(
        rules: &Rules,
        line: &ShellLine<'_>,
        does: &LineClassification<'_>,
        sends: &[Send],
        runs_on: RunsOn,
    ) -> Self {
        // A word that is only known once the line runs counts as a file that stays wherever one is changed.
        let is_told = |reason: &Unresolved| *reason == Unresolved::DynamicArgument;
        let is_all_told = does.segments.iter().flat_map(|segment| &segment.unresolved).all(is_told);

        if changes_any(rules, line, does, sends, runs_on) {
            Self::Some
        } else if is_all_told && does.actions().are_within(TOLD_BY_NAME) {
            Self::None
        } else {
            Self::Untold
        }
    }
}

/// The files the line names as what it changes and that stay, each by its whole path. A name that is only known once the
/// line runs is left out, and so is one below a home folder the line writes the short way.
pub fn named_files(line: &ShellLine<'_>, does: &LineClassification<'_>, folder: &str) -> Vec<String> {
    let Some(commands) = commands_knowing(line, folder, &[TEMPORARY_VARIABLE]) else {
        return Vec::new();
    };
    let (of_segments, of_groups) = commands.split_at(line.segments.len());
    let writes_behind_group = line.compound_redirects.iter().any(shell::Redirect::writes_file);
    let mut named = BTreeSet::new();
    let mut follow = |word: &Option<String>, command: &Command| {
        let path = word.as_deref().map(|word| from_folder(word, &command.folder));

        named.extend(path.filter(|path| path.starts_with('/') && !is_temporary(path)));
    };

    for ((segment, does), command) in line.segments.iter().zip(&does.segments).zip(of_segments) {
        let redirects = segment.redirects.iter().zip(&command.targets);

        redirects.filter(|(redirect, _)| redirect.writes_file()).for_each(|(_, target)| follow(target, command));
        changed_words(does, command).into_iter().for_each(|word| follow(word, command));
    }

    for group in of_groups.iter().filter(|_| writes_behind_group) {
        group.targets.iter().for_each(|target| follow(target, group));
    }

    named.into_iter().take(NAMED_MOST).collect()
}

/// Whether the path lies in a folder for temporary files the agent may write in where it runs.
pub fn is_temporary_on(path: &str, runs_on: RunsOn) -> bool {
    is_temporary(path) && (runs_on == RunsOn::Container || !SHARED_TEMPORARY.iter().any(|folder| is_in(folder, path)))
}

/// Whether the path lies in a folder for temporary files.
pub fn is_temporary(path: &str) -> bool {
    TEMPORARY_FOLDERS.iter().any(|folder| is_in(folder, path)) || path.contains(JOURNAL_TEMPORARY)
}

/// What a command of a line is as a request, beside what it changes by its words.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
enum Send {
    /// Judged by what it changes, as any command is.
    Judged,
    /// One of the shapes that change nothing, whatever its words say.
    Free,
    /// It may change something at the address it goes to.
    Refused,
}

/// What each command of the line is as a request, in the order of its commands.
fn sends_of(rules: &Rules, line: &ShellLine<'_>, runs_on: RunsOn) -> Vec<Send> {
    let Some(commands) = commands_knowing(line, "", &[TEMPORARY_VARIABLE]) else {
        return Vec::new();
    };
    let (of_segments, _) = by_segment(&commands, line.segments.len());
    // A shape is free only in a line the shell runs as it is written.
    let is_as_written = is_as_written(line);
    let mut before = None;
    let mut forms = 0;
    let mut sends: Vec<_> = line
        .segments
        .iter()
        .zip(&of_segments)
        .map(|(segment, command)| {
            let is_fed = before == Some(shell::Join::Pipe)
                || segment.redirects.iter().any(|redirect| redirect.redirect_type.text().starts_with('<'));

            before = Some(segment.join);

            let program = command.program.as_deref().unwrap_or_default();
            if is_as_written && is_discarding_request(program, &command.arguments) {
                Send::Free
            } else if is_as_written && runs_on == RunsOn::Container && is_own_form(program, &command.arguments) {
                forms += 1;

                Send::Free
            } else if changes_elsewhere(rules, segment, command, is_fed) {
                Send::Refused
            } else {
                Send::Judged
            }
        })
        .collect();

    // One form to a line: of two neither is the one shape.
    if forms > 1 {
        for (send, command) in sends.iter_mut().zip(&of_segments) {
            let program = command.program.as_deref().unwrap_or_default();

            if is_own_form(program, &command.arguments) {
                *send = Send::Refused;
            }
        }
    }

    sends
}

/// Whether the command sends a changing request by words no file is named by, also behind a program that runs it.
fn changes_elsewhere(rules: &Rules, segment: &Segment<'_>, command: &Command, is_fed: bool) -> bool {
    let Some(name) = program_behind(rules, segment) else {
        return false;
    };
    let words: Vec<_> = std::iter::once(&command.program).chain(&command.arguments).cloned().collect();
    let at = words.iter().position(|word| word.as_deref().is_some_and(|word| name_of(word) == name));

    // Words that cannot be read count as a change.
    at.is_some_and(|at| words.get(at + 1..).is_none_or(|behind| is_changing_request(&name, behind, is_fed)))
}

/// The name of the program the command runs on this machine, also behind one that runs it, such as `timeout`.
fn program_behind(rules: &Rules, segment: &Segment<'_>) -> Option<String> {
    let behind = rules.command_behind(segment).filter(|behind| !behind.is_in_container)?;
    let written = segment.program.iter().chain(&segment.arguments).nth(behind.start)?.literal()?;

    Some(name_of(&String::from_utf8_lossy(&written)).to_owned())
}

/// The name of a program without its folder.
fn name_of(program: &str) -> &str {
    program.rsplit('/').next().unwrap_or(program)
}

/// Whether a command of the line, or a redirect behind a group of them, changes a file that stays.
fn changes_any(
    rules: &Rules,
    line: &ShellLine<'_>,
    does: &LineClassification<'_>,
    sends: &[Send],
    runs_on: RunsOn,
) -> bool {
    // A line too large to work out counts as one that changes files.
    let Some(commands) = commands_knowing(line, "", &[TEMPORARY_VARIABLE]) else {
        return true;
    };
    let (of_segments, of_groups) = by_segment(&commands, line.segments.len());
    let segments = line.segments.iter().zip(&does.segments).zip(of_segments);
    let is_written = |target: &Option<String>, command: &Command| {
        !is_no_file(target.as_deref()) && stays(target.as_deref(), &command.folder, runs_on)
    };

    let writes_behind_group = line.compound_redirects.iter().any(shell::Redirect::writes_file)
        && of_groups.iter().any(|group| group.targets.iter().any(|target| is_written(target, group)));

    writes_behind_group
        || segments.enumerate().any(|(at, ((segment, does), command))| {
            let writes_by_redirect = segment.redirects.iter().zip(&command.targets);
            let writes_by_redirect = writes_by_redirect
                .into_iter()
                .any(|(redirect, target)| redirect.writes_file() && is_written(target, command));
            // A word of one that fetches may be an address, so only a whole path is a file.
            let fetches = program_behind(rules, segment).is_some_and(|name| FETCHES.contains(&name.as_str()));
            let changes_itself =
                sends.get(at) != Some(&Send::Free) && changes_lasting_file(does, command, fetches, runs_on);

            writes_by_redirect || changes_itself
        })
}

/// The command of each segment, and behind them those of the redirects after a group. A git with -C was taken as two
/// commands, of which the first is its segment's.
fn by_segment(commands: &[Command], segments: usize) -> (Vec<&Command>, &[Command]) {
    let mut rest = commands;
    let mut firsts = Vec::with_capacity(segments);

    while firsts.len() < segments {
        let Some((first, behind)) = rest.split_first() else {
            break;
        };
        let is_git_in_folder = first.program.as_deref() == Some("git")
            && first.arguments.iter().nth_back(1).is_some_and(|word| word.as_deref() == Some("-C"));
        let behind_second = behind
            .split_first()
            .filter(|(second, _)| is_git_in_folder && second.program == first.program)
            .map(|(_, after)| after);

        firsts.push(first);
        rest = behind_second.unwrap_or(behind);
    }

    (firsts, rest)
}

/// Whether what the word names is no file.
fn is_no_file(word: Option<&str>) -> bool {
    word.is_some_and(|word| NO_FILES.contains(&word))
}

/// Whether the command itself changes a file that stays, or files it does not name.
fn changes_lasting_file(does: &SegmentClassification<'_>, command: &Command, fetches: bool, runs_on: RunsOn) -> bool {
    if !changes_files(does, command) {
        return false;
    }

    let changed = changed_words(does, command);

    changed.is_empty()
        || changed.into_iter().any(|word| {
            let word = word.as_deref();

            (fetches && !word.is_some_and(|word| word.starts_with('/'))) || stays(word, &command.folder, runs_on)
        })
}

/// Whether the command itself changes files, other than one it makes for a moment.
fn changes_files(does: &SegmentClassification<'_>, command: &Command) -> bool {
    is_any_of(does, &CHANGES) && command.program.as_deref() != Some(MAKES_TEMPORARY)
}

/// The words of the command that name what it changes; none for one that changes nothing, or files it does not name.
fn changed_words<'command>(
    does: &SegmentClassification<'_>,
    command: &'command Command,
) -> Vec<&'command Option<String>> {
    if !changes_files(does, command) || is_any_of(does, &NAMES_NONE) {
        return Vec::new();
    }

    let is_option = |word: &Option<String>| word.as_deref().is_some_and(|word| word.starts_with('-'));
    let mut words: Vec<_> = command.arguments.iter().filter(|word| !is_option(word)).collect();

    if command.program.as_deref() == Some(COPIES) {
        words.drain(..words.len().saturating_sub(1));
    }

    words
}

/// Whether the command does any of these.
fn is_any_of(does: &SegmentClassification<'_>, actions: &[Action]) -> bool {
    actions.iter().any(|action| does.actions.has(*action))
}

/// Whether what the word names stays; also for a word that is only known once the line runs.
fn stays(word: Option<&str>, folder: &str, runs_on: RunsOn) -> bool {
    word.is_none_or(|word| word.contains(ADDRESS) || !is_temporary_on(&from_folder(word, folder), runs_on))
}
