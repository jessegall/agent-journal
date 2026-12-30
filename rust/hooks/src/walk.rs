//! Which commands and search tools go through the contents of a whole folder, the same as PHP says
//! (Domain\Core\Agents\Support\FolderWalkReader).

use crate::words::Command;

/// The searches that go through a folder when told to.
const GREPS: [&str; 3] = ["grep", "egrep", "fgrep"];

/// The searches that go through a folder by themselves and leave hidden files out unless told otherwise.
const DEEP_SEARCHES: [&str; 3] = ["rg", "ag", "ack"];

/// The options that make a deep search read hidden files too.
const HIDDEN_OPTIONS: [&str; 6] = ["--hidden", "--unrestricted", "--glob", "--iglob", "--no-ignore-dot", "-."];

/// The actions of find that hand the files it finds to a command.
const FIND_ACTIONS: [&str; 4] = ["-exec", "-execdir", "-ok", "-okdir"];

/// Whether the command reads the files of each folder it is given. `is_handed_on` says whether the line gives names to
/// another command with xargs.
pub fn walks(command: &Command, is_handed_on: bool) -> bool {
    let words = command.program.iter().chain(command.arguments.iter().flatten()).map(String::as_str);
    let words: Vec<_> = words.collect();
    let has = |names: &[&str]| words.iter().any(|word| names.contains(word));
    let program = |names: &[&str]| words.iter().any(|word| names.contains(&name_of(word)));

    if program(&GREPS) {
        let is_recursive = has(&["--recursive", "--dereference-recursive", "--directories=recurse", "-drecurse"])
            || words.windows(2).any(|pair| pair == ["-d", "recurse"])
            || words.iter().any(|word| has_flag(word, "rR", "efmABCdD"));

        return is_recursive || (program(&["git"]) && has(&["--no-index", "--untracked"]));
    }

    if program(&DEEP_SEARCHES) {
        return words.iter().any(|word| {
            HIDDEN_OPTIONS.iter().any(|option| word.split('=').next() == Some(*option))
                || has_flag(word, "ug.", "tTefABCmMEjd")
        });
    }

    if program(&["diff"]) {
        return has(&["--recursive"]) || words.iter().any(|word| has_flag(word, "r", "UCIxXSF"));
    }

    program(&["find"]) && (is_handed_on || has(&FIND_ACTIONS))
}

/// Whether the path names a folder rather than a file, as far as its name says.
pub fn is_folder_name(path: &str) -> bool {
    let name = path.rsplit('/').next().unwrap_or_default();

    !name.rsplit_once('.').is_some_and(|(start, end)| {
        !start.is_empty() && !end.is_empty() && end.chars().all(|sign| sign.is_alphanumeric())
    })
}

/// Whether the word is a group of short options that holds one of the flags before one that takes a value.
fn has_flag(word: &str, flags: &str, with_value: &str) -> bool {
    let Some(group) = word.strip_prefix('-').filter(|group| !group.starts_with('-')) else {
        return false;
    };

    group.chars().take_while(|sign| !with_value.contains(*sign)).any(|sign| flags.contains(sign))
}

/// The program without its folder.
fn name_of(word: &str) -> &str {
    word.trim_end_matches('/').rsplit('/').next().unwrap_or_default()
}
