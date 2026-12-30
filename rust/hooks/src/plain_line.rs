//! Whether a line does nothing besides running the commands written in it, the same as PHP says
//! (App\Engine\Shell\Lines\PlainLineMatcher).

use shell::{Argument, Outcome, Redirect, Rules, Segment, ShellLine, Value, ValueType};

/// The folders of the programs of a machine, in which a program is the one its name says.
const PROGRAM_FOLDERS: [&str; 4] = ["/usr/bin/", "/bin/", "/usr/local/bin/", "/opt/homebrew/bin/"];

/// The options of Git that may stand before its subcommand and name no program.
const GIT_FLAGS: [&str; 5] = ["--no-pager", "-P", "--no-optional-locks", "--literal-pathspecs", "--no-replace-objects"];

/// The long options of Git that name a program or a setting, however much of them is written.
const GIT_PROGRAM_OPTIONS: [&str; 7] =
    ["--config-env", "--exec-path", "--exec", "--upload-pack", "--receive-pack", "--extcmd", "--open-files-in-pager"];

/// What opens a command inside a parameter or a sum.
const HIDDEN_COMMANDS: [&str; 4] = ["$(", "`", "<(", ">("];

/// Whether the line was read whole, each of its parts runs a program written by its name, nothing is set before one, no
/// file is written by a redirect, and no option of Git names a program.
pub(crate) fn is_plain(line: &ShellLine<'_>, rules: &Rules) -> bool {
    line.outcome == Outcome::Complete
        && !line.compound_redirects.iter().any(|redirect| is_risky_redirect(redirect, line.source))
        && line.segments.iter().all(|segment| is_plain_segment(segment, line.source, rules))
}

fn is_plain_segment(segment: &Segment<'_>, source: &str, rules: &Rules) -> bool {
    let Some(program) = segment.program.as_ref().and_then(Argument::literal) else {
        return false;
    };
    let program = String::from_utf8_lossy(&program);
    let name = program.rsplit('/').next().unwrap_or_default();
    let is_named = !program.contains('/') || PROGRAM_FOLDERS.iter().any(|folder| program == format!("{folder}{name}"));

    segment.assignments.is_empty()
        && is_named
        && rules.command_behind(segment).is_some_and(|behind| behind.start == 0)
        && !segment.redirects.iter().any(|redirect| is_risky_redirect(redirect, source))
        && !segment.arguments.iter().any(|argument| hides_command(&argument.values, source))
        && (name != "git" || names_no_program(&segment.arguments))
}

/// Whether the redirect writes a file, or runs a command that is not read.
fn is_risky_redirect(redirect: &Redirect<'_>, source: &str) -> bool {
    redirect.writes_file() || redirect.arguments().any(|argument| hides_command(&argument.values, source))
}

/// Whether a parameter or a sum holds a command, which is not read as one of the line.
fn hides_command(values: &[Value<'_>], source: &str) -> bool {
    values.iter().any(|value| match value.value_type {
        ValueType::Parameter | ValueType::Arithmetic => {
            let written = String::from_utf8_lossy(value.span.slice(source.as_bytes()));

            HIDDEN_COMMANDS.iter().any(|opening| written.get(2..).is_some_and(|inside| inside.contains(opening)))
        }
        ValueType::DoubleQuoted => hides_command(&value.values, source),
        _ => false,
    })
}

/// Whether no option of this call of Git names a program or a setting that could name one. Before the subcommand only
/// the options known to name none may stand.
fn names_no_program(arguments: &[Argument<'_>]) -> bool {
    let mut words = arguments.iter();

    loop {
        let Some(word) = words.next() else { return true };
        let Some(text) = word.literal() else { return false };
        let text = String::from_utf8_lossy(&text);

        if text == "-C" {
            // One word, so nothing in it can stand for another option.
            if words.next().is_some_and(|folder| folder.literal().is_none() && !folder.is_quoted()) {
                return false;
            }
        } else if !text.starts_with('-') {
            break;
        } else if !GIT_FLAGS.contains(&&*text) {
            return false;
        }
    }

    words
        .map_while(|word| match word.literal() {
            Some(text) if &*text == b"--" => None,
            text => Some(text),
        })
        .flatten()
        .all(|text| !is_program_option(&String::from_utf8_lossy(&text)))
}

fn is_program_option(word: &str) -> bool {
    if !word.starts_with("--") {
        return word.starts_with("-c");
    }

    let name = word.split('=').next().unwrap_or_default();

    name.len() > 3 && GIT_PROGRAM_OPTIONS.iter().any(|option| option.starts_with(name))
}
