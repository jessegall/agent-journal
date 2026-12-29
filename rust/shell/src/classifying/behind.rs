//! The command that a segment runs behind its wrappers, such as the one after `sudo`, `timeout 5` or `docker exec app`.

use crate::classifying::Rules;
use crate::classifying::assignment::is_assignment;
use crate::classifying::call::folder_and_name;
use crate::classifying::rule::WrapperRule;
use crate::classifying::words::{Word, Words, is_one_of};
use crate::wrapping::WRAPPER;
use crate::{Argument, Segment};

/// The programs that run a command in a container.
const CONTAINER_PROGRAMS: [&str; 2] = ["docker", "podman"];

/// The options of the journal's own wrapper, which stand before the id of the command.
const OWN_OPTIONS: [&str; 2] = ["--detach", "--unreported"];

/// Where the command behind the wrappers of a segment stands.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub struct Behind {
    /// Its place among the program of the segment and the arguments after it.
    pub start: usize,
    /// Whether a wrapper runs it in a container.
    pub is_in_container: bool,
}

impl Rules {
    /// The command the segment runs behind its wrappers; none when that is only known once the line runs.
    pub fn command_behind(&self, segment: &Segment<'_>) -> Option<Behind> {
        let words: Vec<_> = segment.program.iter().chain(&segment.arguments).map(Argument::literal).collect();
        let mut is_in_container = false;
        let mut command = words.as_slice();

        loop {
            let (program, arguments) = command.split_first()?;
            let (_, name) = folder_and_name(program.as_deref()?);

            if name == WRAPPER.as_bytes() {
                command = after_own_wrapper(arguments);
                continue;
            }

            let program = self.program_named(String::from_utf8_lossy(name));
            let given = self.without_leading_options(&program, arguments);

            let Some(wrapper) = self.wrapper_of(&program, &given) else {
                return Some(Behind { start: words.len() - command.len(), is_in_container });
            };

            if wrapper.names_program && Words::new(arguments).is_at(&["-v", "-V"]) {
                return None;
            }

            is_in_container |= CONTAINER_PROGRAMS.contains(&&*program);
            command = words.get(words.len() - words_behind(wrapper, &given)..)?;
        }
    }
}

/// The command after the options of the journal's own wrapper and the id it follows it under.
fn after_own_wrapper<'w, 'a>(arguments: &'w [Word<'a>]) -> &'w [Word<'a>] {
    let mut words = Words::new(arguments);

    while words.is_at(&OWN_OPTIONS) {
        words.advance(1);
    }

    words.advance(1);
    words.rest()
}

/// How many words are left after what the wrapper takes itself. An option its rule does not have counts as one word.
fn words_behind(wrapper: &WrapperRule, given: &[Word<'_>]) -> usize {
    let mut words = Words::new(given);
    words.advance(wrapper.subcommands.len());

    while let Some(text) = words.text() {
        if is_one_of(text, &["--"]) {
            words.advance(1);
            break;
        }

        if !words.is_at_option() && !(wrapper.takes_assignments && is_assignment(text)) {
            break;
        }

        words.advance(wrapper.option_for(text).map_or(1, |option| option.width(text)));
    }

    words.advance(wrapper.leading_operands);
    words.rest().len()
}

#[cfg(test)]
mod tests {
    use std::borrow::Cow;

    use super::*;
    use crate::{Dialect, ShellLine};

    /// The words behind the wrappers of a line with one command, and whether they run in a container.
    fn behind(source: &str) -> Option<(String, bool)> {
        let rules = Rules::from_json(include_str!("../../../../resources/shell/classification-rules.json")).ok()?;
        let line = ShellLine::read(source, Dialect::Bash);
        let segment = line.segments.first()?;
        let found = rules.command_behind(segment)?;
        let words = segment.program.iter().chain(&segment.arguments).skip(found.start);
        let words: Vec<Cow<'_, [u8]>> = words.filter_map(Argument::literal).collect();

        Some((String::from_utf8_lossy(&words.join(&b' ')).into_owned(), found.is_in_container))
    }

    #[test]
    fn a_command_without_a_wrapper_is_its_own() {
        assert_eq!(behind("go test ./..."), Some(("go test ./...".to_owned(), false)));
    }

    #[test]
    fn a_command_lookup_runs_nothing() {
        assert_eq!(behind("command -v gh release create"), None);
        assert_eq!(behind("command -V gh"), None);
    }

    #[test]
    fn every_wrapper_is_taken_off_with_its_options() {
        assert_eq!(behind("sudo -u app env A=1 timeout 5 ./run.sh -x"), Some(("./run.sh -x".to_owned(), false)));
        assert_eq!(behind("nohup -- mvn verify"), Some(("mvn verify".to_owned(), false)));
    }

    #[test]
    fn a_command_in_a_container_says_so() {
        assert_eq!(behind("docker compose exec -T app sh -c 'ls'"), Some(("sh -c ls".to_owned(), true)));
        assert_eq!(behind("docker ps"), Some(("docker ps".to_owned(), false)));
    }

    #[test]
    fn the_wrapper_of_the_journal_is_taken_off_too() {
        assert_eq!(behind("journal-command-executor --detach 01J node a.js"), Some(("node a.js".to_owned(), false)));
    }

    #[test]
    fn a_program_known_only_once_the_line_runs_gives_nothing() {
        assert_eq!(behind("sudo $TOOL now"), None);
        assert_eq!(behind("sudo"), None);
    }
}
