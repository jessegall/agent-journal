//! Whether the shell runs a line exactly as it is written, so a shape of a request can be read off its words: plain
//! commands joined by `;`, `&&` or `|`, each word plain text or quoted, and none that changes what the shell does next.

use shell::{Argument, Join, Outcome, Segment, ShellLine, Span};

/// The only commands a line with a shape may hold, each written without quotes: none of them changes what a shell does
/// with a later command.
const BESIDE: &[&str] = &[
    "cd", "echo", "pwd", "true", "false", "sleep", "cat", "head", "tail", "grep", "sed", "jq", "wc", "sort", "uniq",
    "tr", "cut", "ls", "mkdir", "touch", "rm", "curl", "wget",
];

/// The questions about a file the test of the shell may ask: others can set a variable.
const TESTS: [&str; 4] = ["-d", "-f", "-e", "-s"];

/// What the shell changes in a word when it stands there without quotes.
const EXPANDS: [char; 12] = ['{', '}', '*', '?', '[', ']', '~', '$', '`', '(', ')', '<'];

/// What may stand between two commands.
const BETWEEN: [char; 7] = [' ', '\t', '\n', '\r', ';', '&', '|'];

/// Whether the shell runs the line as it is written.
pub(crate) fn is_as_written(line: &ShellLine<'_>) -> bool {
    let mut end = 0;
    let is_each = line.segments.iter().all(|segment| {
        let is_apart = is_between(line.source, Span::new(end, segment.span.start));

        end = segment.span.end;

        is_apart && is_joined(segment.join) && is_plain_command(segment, line.source)
    });

    line.outcome == Outcome::Complete
        && line.compound_redirects.is_empty()
        && is_each
        && is_between(line.source, Span::new(end, line.source.len()))
}

fn is_between(source: &str, span: Span) -> bool {
    let between = String::from_utf8_lossy(span.slice(source.as_bytes())).replace("\\\n", "");

    between.chars().all(|sign| BETWEEN.contains(&sign))
}

const fn is_joined(join: Join) -> bool {
    matches!(join, Join::And | Join::Pipe | Join::Sequence | Join::End)
}

fn is_plain_command(segment: &Segment<'_>, source: &str) -> bool {
    let text = |argument: &Argument<'_>| String::from_utf8_lossy(argument.span.slice(source.as_bytes())).into_owned();
    let Some(program) = segment.program.as_ref() else {
        return false;
    };
    let name = text(program);
    let arguments: Vec<_> = segment.arguments.iter().map(&text).collect();
    let mut targets = segment.redirects.iter().map(|redirect| text(&redirect.target));
    // The test of the shell is written as a bracket, which stands alone and expands to nothing.
    let is_allowed = match (name.as_str(), arguments.as_slice()) {
        ("[", [question, word, end]) => TESTS.contains(&question.as_str()) && is_written_out(word) && end == "]",
        _ => BESIDE.contains(&name.as_str()) && arguments.iter().all(|word| is_written_out(word)),
    };

    segment.assignments.is_empty()
        && is_allowed
        && targets.all(|word| is_written_out(&word))
        && segment.redirects.iter().all(|redirect| redirect.here_document.is_none())
}

/// Whether the word is plain text or quoted: nothing in it is left for the shell to work out, but the value of a
/// variable between double quotes.
fn is_written_out(word: &str) -> bool {
    let mut signs = word.chars().peekable();
    let mut is_double = false;

    while let Some(sign) = signs.next() {
        match sign {
            '\\' => {
                signs.next();
            }
            '"' => is_double = !is_double,
            '\'' if !is_double => {
                if !signs.by_ref().any(|inside| inside == '\'') {
                    return false;
                }
            }
            '`' if is_double => return false,
            '$' if is_double => {
                if !takes_name(&mut signs) {
                    return false;
                }
            }
            sign if !is_double && (EXPANDS.contains(&sign) || sign == '>') => return false,
            _ => {}
        }
    }

    !is_double
}

/// Takes what stands behind a `$`: a variable by its name, with or without braces, and nothing that works more out, as
/// zsh does with a bracket right behind a name.
fn takes_name(signs: &mut std::iter::Peekable<std::str::Chars<'_>>) -> bool {
    let is_named = |sign: &char| sign.is_ascii_alphanumeric() || *sign == '_';

    match signs.peek() {
        Some('(' | '[') => false,
        Some('{') => {
            signs.next();

            while signs.next_if(is_named).is_some() {}

            signs.next() == Some('}')
        }
        _ => {
            while signs.next_if(is_named).is_some() {}

            signs.peek() != Some(&'[')
        }
    }
}
