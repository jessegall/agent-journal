//! Whether a command only checks single files, which is done within a second, so it needs no process; the same as PHP says
//! (Domain\Core\Agents\Support\FileLintReader).

use shell::Segment;

use crate::run_text::is_word_sign;

/// The option with which a command only reads the syntax of a file, by the command.
const SYNTAX_OPTIONS: [(&str, &[&str]); 8] = [
    ("php", &["-l", "--syntax-check"]),
    ("sh", &["-n"]),
    ("bash", &["-n"]),
    ("dash", &["-n"]),
    ("zsh", &["-n"]),
    ("node", &["-c", "--check"]),
    ("ruby", &["-c"]),
    ("perl", &["-c"]),
];

/// The commands that lint the files they are given.
const LINTERS: [&str; 10] =
    ["pint", "php-cs-fixer", "phpcs", "prettier", "eslint", "oxlint", "biome", "stylelint", "shellcheck", "hadolint"];

/// The words with which a linter gets its task, next to the files.
const SUBCOMMANDS: [&str; 4] = ["check", "lint", "format", "fix"];

/// The options of a linter whose value is the word after them.
const OPTIONS_WITH_VALUE: [&str; 8] =
    ["--config", "--config-path", "--ignore-path", "--rules", "--standard", "--format", "-c", "-f"];

/// The commands that run the linter in their arguments elsewhere or fetch it first.
const CARRIERS: [&str; 9] = ["docker", "podman", "npx", "bunx", "env", "command", "time", "timeout", "xargs"];

/// What stands for a word known only when the line runs, which is no name of a file.
const UNKNOWN_WORD: &str = "$";

/// Whether the command only checks single files.
pub fn is_file_lint(segment: &Segment<'_>) -> bool {
    let words: Vec<String> = segment
        .program
        .iter()
        .chain(&segment.arguments)
        .map(|word| word.literal().map_or(UNKNOWN_WORD.to_owned(), |text| String::from_utf8_lossy(&text).into_owned()))
        .collect();

    linter_in(&words).is_some_and(|(linter, arguments)| checks_files(linter, arguments))
}

/// The linter with its arguments: the command itself, or the one it runs elsewhere.
fn linter_in(words: &[String]) -> Option<(&str, &[String])> {
    let (program, _) = words.split_first()?;

    if !is_linter(program) && !CARRIERS.contains(&base_name(program)) {
        return None;
    }

    let place = words.iter().position(|word| is_linter(word))?;
    let (linter, arguments) = words.get(place..)?.split_first()?;

    Some((base_name(linter), arguments))
}

/// Whether the word, written with its folder or without it, is a command that can lint single files.
fn is_linter(word: &str) -> bool {
    let command = base_name(word);

    LINTERS.contains(&command) || syntax_options_of(command).is_some()
}

fn syntax_options_of(command: &str) -> Option<&'static [&'static str]> {
    SYNTAX_OPTIONS.iter().find(|(name, _)| *name == command).map(|(_, options)| *options)
}

/// Whether the linter reads only the syntax of a file, or lints files that are all named.
fn checks_files(linter: &str, arguments: &[String]) -> bool {
    if let Some(options) = syntax_options_of(linter) {
        return arguments.first().is_some_and(|option| options.contains(&option.as_str()));
    }

    let before = std::iter::once(None).chain(arguments.iter().map(Some));
    let mut files = arguments
        .iter()
        .zip(before)
        .filter(|(_, before)| !before.is_some_and(|option| OPTIONS_WITH_VALUE.contains(&option.as_str())))
        .map(|(word, _)| word.as_str())
        .filter(|word| !word.starts_with('-') && !SUBCOMMANDS.contains(word))
        .peekable();

    files.peek().is_some() && files.all(is_file)
}

/// Whether the word names one file: with an extension and without a wildcard.
fn is_file(word: &str) -> bool {
    word.rsplit_once('.').is_some_and(|(name, extension)| {
        !name.is_empty()
            && !name.contains(['*', '?'])
            && !name.ends_with(['/', '.'])
            && !extension.is_empty()
            && extension.chars().all(is_word_sign)
    })
}

/// The last part of a path.
pub fn base_name(path: &str) -> &str {
    path.trim_end_matches('/').rsplit('/').next().unwrap_or_default()
}
