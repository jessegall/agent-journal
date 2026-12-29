//! Whether a line prints the environment of a program, where the key of a run stands; the same as PHP says
//! (Domain\Core\Agents\ShellLines\EnvironmentGuard).

use shell::{Argument, Dialect, Outcome, Rules, Segment, ShellLine, Value, ValueType};

use crate::endings::inner_line_of;
use crate::lint::base_name;
use crate::run_text::{places_of, run_text_of};

/// The variable that holds the key of a run.
const KEY: &str = "JOURNAL_TOKEN";

/// How deep lines inside lines are read.
const DEPTH_LIMIT: usize = 32;

/// The letters of ps options that take the rest of their word, or the next word, as their value.
const PS_VALUE_LETTERS: &str = "oOpuUtgGsCNk";

/// The same for the letters written without a dash, where u only picks what is shown.
const PS_PLAIN_VALUE_LETTERS: &str = "oOpUtk";

/// The long options of ps whose value is the next word.
const PS_VALUE_OPTIONS: [&str; 14] = [
    "--sort",
    "--pid",
    "--ppid",
    "--format",
    "--user",
    "--group",
    "--cols",
    "--columns",
    "--width",
    "--rows",
    "--lines",
    "--sid",
    "--tty",
    "--quick-pid",
];

/// The words before a command in a loop or a block.
const LEADING_WORDS: [&str; 11] =
    ["do", "then", "else", "elif", "if", "while", "until", "!", "sudo", "xargs", "command"];

/// Whether a command of the line, or of a line it gives to a shell, prints an environment.
pub fn prints_environment(rules: &Rules, line: &ShellLine<'_>) -> bool {
    prints_in(rules, line, 0)
}

fn prints_in(rules: &Rules, line: &ShellLine<'_>, depth: usize) -> bool {
    line.segments.iter().any(|segment| segment_prints(rules, segment, line, depth)) || block_prints(line)
}

fn segment_prints(rules: &Rules, segment: &Segment<'_>, line: &ShellLine<'_>, depth: usize) -> bool {
    let arguments: Vec<_> = segment.program.iter().chain(&segment.arguments).collect();
    let words: Vec<_> = arguments.iter().map(|argument| word_of(argument)).collect();
    let targets = segment.redirects.iter().map(|redirect| word_of(&redirect.target));

    if words.iter().cloned().chain(targets).any(|word| is_environment_file(&word)) {
        return true;
    }

    let Some(behind) = rules.command_behind(segment) else {
        return is_bare_env(&words);
    };
    let command = words.get(behind.start..).unwrap_or_default();
    let written = arguments.get(behind.start..).unwrap_or_default();

    if command_prints(command) || echoes_key(command, written, line) {
        return true;
    }

    let Some((program, _)) = command.split_first() else {
        return false;
    };

    depth < DEPTH_LIMIT
        && inner_line_of(base_name(program), written.get(1..).unwrap_or_default())
            .is_some_and(|inner| prints_in(rules, &ShellLine::read(&inner, Dialect::Bash), depth + 1))
}

/// Whether a loop or a block, which is not split in commands, prints an environment.
fn block_prints(line: &ShellLine<'_>) -> bool {
    if line.outcome == Outcome::Complete {
        return false;
    }

    let text = run_text_of(line.source);
    let commands: Vec<Vec<String>> =
        text.split([';', '|', '&', '(', ')', '{', '}', '\n', '`']).map(block_words).collect();

    if commands.iter().any(|words| command_prints(words) || is_bare_env(words)) {
        return true;
    }

    let names_key = [format!("${KEY}"), format!("${{{KEY}")].iter().any(|name| line.source.contains(name.as_str()));
    let echoes = commands.iter().any(|words| words.first().is_some_and(|program| is_echo(program)));

    (names_key && echoes) || names_environment_file(line.source)
}

/// The words of a command in a loop or a block, without the words that lead up to it.
fn block_words(piece: &str) -> Vec<String> {
    piece.split_whitespace().skip_while(|word| LEADING_WORDS.contains(word)).map(str::to_owned).collect()
}

/// Whether the text holds the path of an environment file.
fn names_environment_file(source: &str) -> bool {
    places_of(source, "/proc/").any(|(_, after)| {
        let path = after.split([' ', '\t', '\n', '\r', '\'', '"']).next().unwrap_or_default();

        path.match_indices("environ").any(|(start, _)| {
            let rest = path.split_at(start + "environ".len()).1;

            !rest.starts_with(|sign: char| sign.is_ascii_alphanumeric() || sign == '_')
        })
    })
}

/// The text of the argument, with a star for each part that is only known when the line runs.
fn word_of(argument: &Argument<'_>) -> String {
    argument.values.iter().map(text_of).collect()
}

fn text_of(value: &Value<'_>) -> String {
    match value.value_type {
        ValueType::DoubleQuoted => value.values.iter().map(text_of).collect(),
        kind if kind.is_expansion() => "*".to_owned(),
        _ => value.text.as_deref().map(|text| String::from_utf8_lossy(text).into_owned()).unwrap_or_default(),
    }
}

fn is_environment_file(word: &str) -> bool {
    word.starts_with("/proc/") && word.ends_with("/environ")
}

/// Whether env is given no command to run, so it prints the environment.
fn is_bare_env(words: &[String]) -> bool {
    let Some(place) = words.iter().position(|word| base_name(word) == "env") else {
        return false;
    };
    let mut is_value = false;

    for word in words.iter().skip(place + 1) {
        if is_value {
            is_value = false;
            continue;
        }

        if word == "--help" || word == "--version" || (!word.starts_with('-') && !word.contains('=')) {
            return false;
        }

        is_value = word == "-u" || word == "-C";
    }

    true
}

/// Whether the command, without its wrappers and its program first, prints an environment.
fn command_prints(words: &[String]) -> bool {
    let Some((program, arguments)) = words.split_first() else {
        return false;
    };
    let first = arguments.first().map(String::as_str);

    match base_name(program) {
        "ps" => ps_shows_environment(arguments),
        "printenv" => printenv_prints(arguments),
        "set" => arguments.is_empty(),
        "export" | "declare" | "typeset" => lists_variables(arguments),
        "launchctl" => matches!(first, Some("print" | "procinfo")),
        "docker" | "podman" => inspect_shows_environment(arguments),
        _ => false,
    }
}

/// Whether ps is told to show environments: -E, or an e among the options written without a dash.
fn ps_shows_environment(arguments: &[String]) -> bool {
    let mut is_value = false;

    for argument in arguments {
        if is_value {
            is_value = false;
            continue;
        }

        if argument.starts_with("--") {
            is_value = PS_VALUE_OPTIONS.contains(&argument.as_str());
            continue;
        }

        let dashed = argument.strip_prefix('-');
        let letters = dashed.unwrap_or(argument);

        if dashed.is_none() && !letters.chars().all(|letter| letter.is_ascii_alphabetic()) {
            continue;
        }

        let value_letters = if dashed.is_some() { PS_VALUE_LETTERS } else { PS_PLAIN_VALUE_LETTERS };

        for (index, letter) in letters.char_indices() {
            if letter == 'E' || (letter == 'e' && dashed.is_none()) {
                return true;
            }

            if value_letters.contains(letter) {
                is_value = index + 1 == letters.len();
                break;
            }
        }
    }

    false
}

/// Whether printenv prints every variable, or the key.
fn printenv_prints(arguments: &[String]) -> bool {
    let mut names = arguments.iter().filter(|argument| !argument.starts_with('-')).peekable();

    names.peek().is_none() || names.any(|name| name == KEY)
}

/// Whether export, declare or typeset lists the variables, or the key.
fn lists_variables(arguments: &[String]) -> bool {
    let (options, names): (Vec<&String>, Vec<&String>) =
        arguments.iter().partition(|argument| argument.starts_with('-'));
    let has = |letter: char| options.iter().any(|option| option.contains(letter));

    if !names.is_empty() {
        return has('p') && names.iter().any(|name| *name == KEY);
    }

    options.is_empty() || has('p') || has('x')
}

/// Whether docker inspect of a container shows its environment: without a format, or with one that holds it.
fn inspect_shows_environment(arguments: &[String]) -> bool {
    let arguments = match arguments.split_first() {
        Some((first, rest)) if first == "container" => rest,
        _ => arguments,
    };

    if arguments.first().is_none_or(|first| first != "inspect") {
        return false;
    }

    let line = format!(" {}", arguments.join(" "));
    let is_of_other = ["image", "network", "volume"]
        .iter()
        .any(|kind| line.contains(&format!(" --type {kind}")) || line.contains(&format!(" --type={kind}")));

    if is_of_other {
        return false;
    }

    let Some(format) = format_of(&line) else {
        return true;
    };

    format.contains("Env") || format.contains('*') || format.starts_with("json") || holds_everything(format)
}

/// What follows the first option that gives a format.
fn format_of(line: &str) -> Option<&str> {
    let (start, option) =
        [" -f", " --format"].iter().filter_map(|option| line.find(option).map(|start| (start, *option))).min()?;
    let after = line.split_at(start + option.len()).1;

    Some(after.strip_prefix(['=', ' ']).unwrap_or(after))
}

/// Whether the format writes the whole record or all of its configuration.
fn holds_everything(format: &str) -> bool {
    format.split("{{").skip(1).any(|after| {
        let inside = after.split_once("}}").map_or("", |(inside, _)| inside).trim();
        let field = inside.strip_prefix("json ").map_or(inside, str::trim);

        field == "." || field == ".Config"
    })
}

fn is_echo(program: &str) -> bool {
    matches!(base_name(program), "echo" | "printf" | "print")
}

/// Whether the command writes out the variable that holds the key.
fn echoes_key(command: &[String], written: &[&Argument<'_>], line: &ShellLine<'_>) -> bool {
    command.first().is_some_and(|program| is_echo(program))
        && written.iter().any(|argument| expands_key(&argument.values, line))
}

fn expands_key(values: &[Value<'_>], line: &ShellLine<'_>) -> bool {
    values.iter().any(|value| {
        let is_key = value.value_type == ValueType::Parameter
            && line.source.get(value.span.start..value.span.end).is_some_and(|text| text.contains(KEY));

        is_key || expands_key(&value.values, line)
    })
}
