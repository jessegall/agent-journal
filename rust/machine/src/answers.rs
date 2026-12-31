//! The answers the script of a line already has, each under the name of its question, never by its place in a row.

use std::collections::BTreeMap;

use crate::allowed::amount_of;
use crate::meeting::MOST_NAME_CHARACTERS;

/// The word each answer stands behind.
const FLAG: &str = "--answer";

/// Every question of a first meeting: its name in an answer and the text that asks it.
const QUESTIONS: [(&str, &str); 8] = [
    ("other_journal", "other_journal"),
    ("name", "ask_name"),
    ("places", "ask_places"),
    ("memory", "ask_memory"),
    ("disk", "ask_disk"),
    ("attended", "ask_attended"),
    ("by_itself", "ask_by_itself"),
    ("login", "ask_login"),
];

/// The question that is only asked of a machine that served another journal before.
const ONLY_AT_TIMES: &str = "other_journal";

/// Why the answers cannot be taken.
#[derive(Clone, Debug, Eq, PartialEq)]
pub enum BadAnswer {
    /// A name this program asks no question by.
    Unknown(String),
    /// A question without its answer.
    Missing(&'static str),
    /// An answer its question cannot take, or one given twice.
    Invalid(String),
}

impl BadAnswer {
    /// The text that says it, and the name it is about.
    pub fn text(&self) -> (&'static str, &str) {
        match self {
            Self::Unknown(name) => ("answer_unknown", name),
            Self::Missing(name) => ("answer_missing", name),
            Self::Invalid(name) => ("answer_invalid", name),
        }
    }
}

/// An answer to every question of a first meeting, by the text that asks it.
#[derive(Debug, Default, Eq, PartialEq)]
pub struct Answers(BTreeMap<&'static str, String>);

impl Answers {
    /// Takes the answers out of the arguments and gives the others back; no answers at all when none is named.
    pub fn take(arguments: &[String]) -> Result<(Vec<String>, Option<Self>), BadAnswer> {
        let mut rest = Vec::new();
        let mut answers = Self::default();
        let mut arguments = arguments.iter();

        while let Some(argument) = arguments.next() {
            if argument != FLAG {
                rest.push(argument.clone());
                continue;
            }

            let given = arguments.next().map(String::as_str).unwrap_or_default();

            answers.keep(given)?;
        }

        if answers.0.is_empty() {
            return Ok((rest, None));
        }

        match QUESTIONS.iter().find(|(name, text)| *name != ONLY_AT_TIMES && !answers.0.contains_key(text)) {
            Some((name, _)) => Err(BadAnswer::Missing(name)),
            None => Ok((rest, Some(answers))),
        }
    }

    /// The answer as it would be typed for the question of the text.
    pub(crate) fn typed(&self, text: &str) -> Option<String> {
        self.0.get(text).cloned()
    }

    fn keep(&mut self, given: &str) -> Result<(), BadAnswer> {
        let (name, value) = given.split_once('=').ok_or_else(|| BadAnswer::Invalid(given.to_owned()))?;
        let question = QUESTIONS.iter().find(|(known, _)| *known == name);
        let (name, text) = question.ok_or_else(|| BadAnswer::Unknown(name.to_owned()))?;
        let value = typed_of(name, value.trim()).ok_or_else(|| BadAnswer::Invalid((*name).to_owned()))?;

        match self.0.insert(text, value) {
            Some(_) => Err(BadAnswer::Invalid((*name).to_owned())),
            None => Ok(()),
        }
    }
}

/// The value as a person would type it; none for one the question cannot take.
fn typed_of(name: &str, value: &str) -> Option<String> {
    let fits = match name {
        "name" => {
            let length = value.chars().count();

            length > 0 && length <= MOST_NAME_CHARACTERS && !value.chars().any(char::is_control)
        }
        "places" => value.parse::<u16>().is_ok(),
        "memory" | "disk" => amount_of(value).is_some(),
        _ => {
            return match value {
                "yes" => Some("y".to_owned()),
                "no" => Some("n".to_owned()),
                _ => None,
            };
        }
    };

    fits.then(|| value.to_owned())
}
