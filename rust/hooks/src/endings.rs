//! Whether a line ends programs nobody named one by one, the same as PHP says (Domain\Core\Agents\ShellLines\ProcessGuard).

use shell::{Argument, Dialect, Outcome, Rules, Segment, ShellLine};

use crate::lint::base_name;
use crate::run_text::{is_word_sign, run_text_of, starts_command};

/// The programs that end every program that fits a name.
const ENDING_BY_NAME: [&str; 2] = ["pkill", "killall"];

/// The program that ends the programs whose numbers it is given.
const KILL: &str = "kill";

/// The programs that find others by a name, a port or a list.
const SEARCHES: [&str; 5] = ["pgrep", "pidof", "lsof", "fuser", "ps"];

/// The programs that run the line they are given with `-c`.
const SHELLS: [&str; 4] = ["sh", "dash", "bash", "zsh"];

/// The options of a shell that take the word after them.
const SHELL_VALUE_OPTIONS: [&str; 2] = ["-o", "-I"];

/// The words after which a command starts, also in a loop or a block.
const OPENERS: [&str; 5] = ["do", "then", "else", "xargs", "sudo"];

/// How deep lines inside lines are read.
const DEPTH_LIMIT: usize = 32;

/// Whether the line ends programs by their name or by what a search finds, outside a container.
pub fn ends_unnamed_programs(rules: &Rules, line: &ShellLine<'_>) -> bool {
    ends_programs_in(rules, line, line.source, 0) || ends_programs_in_block(line)
}

/// Whether a command of the line, or of a line it gives to a shell, does so; `whole` is the line all of it stands in.
fn ends_programs_in(rules: &Rules, line: &ShellLine<'_>, whole: &str, depth: usize) -> bool {
    line.segments.iter().any(|segment| {
        let Some((program, arguments)) = command_in(rules, segment) else {
            return false;
        };
        let name = base_name(&program);

        ENDING_BY_NAME.contains(&name)
            || (name == KILL && ends_found_programs(&arguments, whole))
            || (depth < DEPTH_LIMIT
                && inner_line_of(name, &arguments).is_some_and(|inner| {
                    ends_programs_in(rules, &ShellLine::read(&inner, Dialect::Bash), whole, depth + 1)
                }))
    })
}

/// The command behind the wrappers of the segment with its arguments; none for one in a container, whose programs are not
/// those of the user, and for one known only when the line runs.
fn command_in<'s, 'a>(rules: &Rules, segment: &'s Segment<'a>) -> Option<(String, Vec<&'s Argument<'a>>)> {
    let behind = rules.command_behind(segment).filter(|behind| !behind.is_in_container)?;
    let mut words = segment.program.iter().chain(&segment.arguments).skip(behind.start);

    Some((text_of(words.next()?)?, words.collect()))
}

/// Whether kill gets all programs, those a search finds, or its numbers from the command before it, as with xargs.
fn ends_found_programs(arguments: &[&Argument<'_>], whole: &str) -> bool {
    let last = arguments.last().map(|last| text_of(last));
    let is_every_program = arguments.len() > 1 && last == Some(Some("-1".to_owned()));
    let is_without_number = match &last {
        None => true,
        Some(option) => {
            arguments.len() == 1 && option.as_deref().is_some_and(|text| is_option(text) && !lists_signals(text))
        }
    };
    let is_known_when_run = arguments.iter().any(|argument| argument.literal().is_none());

    is_every_program || ((is_without_number || is_known_when_run) && searches_programs(whole))
}

fn is_option(text: &str) -> bool {
    text.starts_with('-')
}

/// Whether the option of kill only names the signals.
fn lists_signals(option: &str) -> bool {
    option.starts_with("-l") || option.starts_with("-L")
}

/// The line a shell runs that is given one with `-c`.
pub(crate) fn inner_line_of(program: &str, arguments: &[&Argument<'_>]) -> Option<String> {
    let name = program.trim_end_matches(|sign: char| sign.is_ascii_digit() || sign == '.');

    if !SHELLS.contains(&name) {
        return None;
    }

    let mut words = arguments.iter();

    while let Some(option) = words.next().and_then(|word| text_of(word)).filter(|text| is_option(text)) {
        if takes_line_after(&option) {
            return words.next().and_then(|line| text_of(line));
        }

        if SHELL_VALUE_OPTIONS.contains(&option.as_str()) {
            words.next();
        }
    }

    None
}

/// Whether the word after the option is the line, as with `-c` and `-lc`.
fn takes_line_after(option: &str) -> bool {
    option
        .strip_prefix('-')
        .and_then(|letters| letters.strip_suffix('c'))
        .is_some_and(|letters| letters.chars().all(|letter| letter.is_ascii_lowercase()))
}

fn text_of(word: &Argument<'_>) -> Option<String> {
    word.literal().map(|text| String::from_utf8_lossy(&text).into_owned())
}

/// Whether a loop or a block, which is not split in commands, ends programs by their name or by a search.
fn ends_programs_in_block(line: &ShellLine<'_>) -> bool {
    if line.outcome == Outcome::Complete {
        return false;
    }

    let text = run_text_of(line.source);
    let ends_by_name =
        ENDING_BY_NAME.iter().any(|name| runs_of(&text, name).any(|after| !after.starts_with(is_name_sign)));

    ends_by_name || (runs_of(&text, KILL).any(gets_numbers_when_run) && searches_programs(&text))
}

/// What stands after each place in the text where a command with this name starts, also one written with its folder.
fn runs_of<'t>(text: &'t str, name: &'t str) -> impl Iterator<Item = &'t str> {
    text.match_indices(name)
        .map(move |(start, _)| (text.split_at(start).0, text.split_at(start + name.len()).1))
        .filter(|(before, _)| starts_program(before))
        .map(|(_, after)| after)
}

/// Whether a program starts after this text, which may end with its folder.
fn starts_program(before: &str) -> bool {
    if !before.ends_with('/') {
        return starts_command(before, &OPENERS);
    }

    let start = before.rfind(|sign: char| sign.is_ascii_whitespace()).map_or(0, |space| space + 1);
    let (earlier, folder) = before.split_at(start);

    folder.contains([';', '&', '|', '(', '{']) || starts_command(earlier, &OPENERS)
}

/// Whether the numbers after a kill are known only when it runs; a text in quotes is an underscore here.
fn gets_numbers_when_run(after: &str) -> bool {
    let mut rest = after;

    loop {
        let read = rest.trim_ascii_start();
        let space = rest.split_at(rest.len() - read.len()).0;
        let mut signs = read.chars();

        if space.contains('\n') {
            return true;
        }

        match signs.next() {
            None | Some('$' | '_' | '`' | ';' | '&' | '|' | ')' | '}') => return true,
            Some('-') if !space.is_empty() => {
                let option = signs.as_str();
                let (letters, following) =
                    option.split_at(option.find(|sign| !is_word_sign(sign)).unwrap_or(option.len()));

                if letters.is_empty() || letters.chars().skip(1).any(|sign| sign == '_') {
                    return !letters.is_empty();
                }

                rest = following;
            }
            Some(_) => return false,
        }
    }
}

/// Whether the text names a program that finds others; `ps -p` only looks at the numbers it is given.
fn searches_programs(text: &str) -> bool {
    SEARCHES.iter().any(|search| {
        text.match_indices(search).any(|(start, _)| {
            let (before, after) = (text.split_at(start).0, text.split_at(start + search.len()).1);
            let is_whole = !before.ends_with(is_name_sign) && !after.starts_with(is_name_sign);

            is_whole && !(*search == "ps" && looks_at_given_numbers(after))
        })
    })
}

/// Whether the option after ps is the one for given numbers.
fn looks_at_given_numbers(after: &str) -> bool {
    let read = after.trim_ascii_start();

    read.len() < after.len()
        && read.strip_prefix("-p").is_some_and(|numbers| numbers.starts_with(|sign: char| sign.is_ascii_whitespace()))
}

/// Whether the sign can stand in the name of a program.
fn is_name_sign(sign: char) -> bool {
    is_word_sign(sign) || sign == '.' || sign == '-'
}
