//! The questions of PHP about a shell command: how it is read, with what each of its parts does, and how it runs in the
//! wrapper.

use std::collections::HashMap;

use laravel::http::{Json, Request};
use laravel::{OrAbort, str};
use serde::de::DeserializeOwned;
use serde::{Deserialize, Serialize};
use shell::{Action, Actions, Dialect, LearnedShapes, Rules, ShellLine, Wrapping};

use crate::shell_line::{RULES, TOKEN_TYPES};
use crate::whole_line::WholeLine;

/// A command to read.
#[derive(Deserialize)]
#[serde(rename_all = "camelCase", deny_unknown_fields)]
struct ReadQuestion {
    /// The command as it was written.
    command: String,
    /// The shell it is written for.
    #[serde(default)]
    dialect: DialectName,
    /// What agents said about commands the rules do not know, by the shape of the command.
    #[serde(default)]
    learned: HashMap<String, Vec<String>>,
}

/// A command to run in the wrapper.
#[derive(Deserialize)]
#[serde(rename_all = "camelCase", deny_unknown_fields)]
struct WrapQuestion {
    /// The command as it was written.
    command: String,
    /// Whether the wrapper fills in the value of a secret.
    fills_secrets: bool,
    /// Whether a line that starts programs without the wrapper gets an id for all of it.
    marks_line: bool,
}

/// The name of a shell in a question.
#[derive(Clone, Copy, Default, Deserialize)]
#[serde(rename_all = "snake_case")]
enum DialectName {
    #[default]
    Bash,
    Zsh,
    Sh,
}

/// A command as it runs.
#[derive(Serialize)]
pub struct WrapAnswer {
    source: String,
    /// The parts of it that the wrapper follows.
    segments: Vec<FollowedSegment>,
}

/// A part of a command that the wrapper follows.
#[derive(Serialize)]
struct FollowedSegment {
    /// The id under which it is followed.
    id: String,
    /// The part as it was written.
    text: String,
}

/// Reads the command in the request.
pub async fn read(request: Request) -> laravel::Result<Json<WholeLine>> {
    let question: ReadQuestion = question_in(&request)?;
    let rules = RULES.as_ref().or_abort(500)?;

    Ok(Json(question.answer(rules)))
}

/// Gives the command in the request as it runs in the wrapper.
pub async fn wrap(request: Request) -> laravel::Result<Json<WrapAnswer>> {
    let question: WrapQuestion = question_in(&request)?;

    Ok(Json(question.answer()))
}

/// The question in the body, taken as it came: the framework takes the spaces off both ends of every value it reads
/// itself.
fn question_in<T: DeserializeOwned>(request: &Request) -> laravel::Result<T> {
    let body = request.content().or_abort(400)?;

    serde_json::from_slice(body).ok().or_abort(422)
}

impl ReadQuestion {
    /// How the command is read by these rules, and by what agents said.
    fn answer(&self, rules: &Rules) -> WholeLine {
        let line = ShellLine::read(&self.command, self.dialect.into());
        let does = self.learned_shapes().complete(&line, rules.classify(&line));

        WholeLine::of(rules, &line, &does)
    }

    /// The actions agents gave; an action this program does not know is left out.
    fn learned_shapes(&self) -> LearnedShapes {
        let shapes = self.learned.iter().map(|(shape, actions)| {
            let known: Actions = actions.iter().filter_map(|name| Action::named(name)).collect();

            (shape.clone(), known)
        });

        shapes.collect()
    }
}

impl WrapQuestion {
    fn answer(&self) -> WrapAnswer {
        let line = ShellLine::read(&self.command, Dialect::Bash);
        let wrapping =
            Wrapping { token_types: &TOKEN_TYPES, fills_tokens: self.fills_secrets, marks_line: self.marks_line };
        let wrapped = wrapping.wrap(&line, || str::ulid().to_string());
        let segments = wrapped.segments.into_iter();

        WrapAnswer {
            source: wrapped.source,
            segments: segments.map(|segment| FollowedSegment { id: segment.id, text: segment.text }).collect(),
        }
    }
}

impl From<DialectName> for Dialect {
    fn from(name: DialectName) -> Self {
        match name {
            DialectName::Bash => Self::Bash,
            DialectName::Zsh => Self::Zsh,
            DialectName::Sh => Self::Sh,
        }
    }
}
