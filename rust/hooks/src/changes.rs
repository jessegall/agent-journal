//! Which files a line changes, as far as that can be told before it runs. What it writes in a temporary folder does not
//! count.

use std::collections::BTreeSet;

use shell::{
    Action, Actions, Dialect, LearnedShapes, LineClassification, Outcome, Rules, Segment, SegmentClassification,
    ShellLine, Unresolved,
};

use crate::places::{from_folder, is_in};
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

impl Changes {
    /// What the line does to them.
    pub fn of(rules: &Rules, line: &ShellLine<'_>, does: &LineClassification<'_>, learned: &LearnedShapes) -> Self {
        if rules.proves_reading(line, does, Dialect::Bash) {
            return Self::None;
        }

        if line.outcome == Outcome::Complete {
            return Self::of_commands(line, does);
        }

        ShellLine::read_through(line.source, Dialect::Bash).map_or(Self::Some, |whole| {
            let does = learned.complete(&whole, rules.classify(&whole));

            Self::of_commands(&whole, &does)
        })
    }

    fn of_commands(line: &ShellLine<'_>, does: &LineClassification<'_>) -> Self {
        // A word that is only known once the line runs counts as a file that stays wherever one is changed.
        let is_told = |reason: &Unresolved| *reason == Unresolved::DynamicArgument;
        let is_all_told = does.segments.iter().flat_map(|segment| &segment.unresolved).all(is_told);

        if changes_any(line, does) {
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

/// Whether the path lies in a folder for temporary files.
pub fn is_temporary(path: &str) -> bool {
    TEMPORARY_FOLDERS.iter().any(|folder| is_in(folder, path)) || path.contains(JOURNAL_TEMPORARY)
}

/// Whether a command of the line, or a redirect behind a group of them, changes a file that stays.
fn changes_any(line: &ShellLine<'_>, does: &LineClassification<'_>) -> bool {
    // A line too large to work out counts as one that changes files.
    let Some(commands) = commands_knowing(line, "", &[TEMPORARY_VARIABLE]) else {
        return true;
    };
    let (of_segments, of_groups) = commands.split_at(line.segments.len());
    let segments = line.segments.iter().zip(&does.segments).zip(of_segments);

    let writes_behind_group = line.compound_redirects.iter().any(shell::Redirect::writes_file)
        && of_groups.iter().any(|group| group.targets.iter().any(|target| stays(target.as_deref(), group)));

    writes_behind_group
        || segments.into_iter().any(|((segment, does), command)| {
            writes_lasting_file(segment, command) || changes_lasting_file(does, command)
        })
}

/// Whether a redirect of the command writes a file that stays.
fn writes_lasting_file(segment: &Segment<'_>, command: &Command) -> bool {
    let redirects = segment.redirects.iter().zip(&command.targets);

    redirects.into_iter().any(|(redirect, target)| redirect.writes_file() && stays(target.as_deref(), command))
}

/// Whether the command itself changes a file that stays, or files it does not name.
fn changes_lasting_file(does: &SegmentClassification<'_>, command: &Command) -> bool {
    if !changes_files(does, command) {
        return false;
    }

    let changed = changed_words(does, command);

    changed.is_empty() || changed.into_iter().any(|word| stays(word.as_deref(), command))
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
fn stays(word: Option<&str>, command: &Command) -> bool {
    word.is_none_or(|word| !is_temporary(&from_folder(word, &command.folder)))
}
