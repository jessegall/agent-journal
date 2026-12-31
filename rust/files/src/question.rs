//! The two questions that can be asked of a project, as they come over a connection.

use serde::{Deserialize, Serialize};

use crate::{FileRead, Listed, Project, Refusal};

/// The most bytes of a question.
pub const QUESTION_BYTES_MOST: usize = 8_192;

/// What is asked. There is nothing else, and an unknown field is refused.
#[derive(Clone, Debug, Deserialize, Eq, PartialEq)]
#[serde(tag = "ask", rename_all = "snake_case", deny_unknown_fields)]
pub enum Question {
    /// What one folder holds; the project itself with an empty path.
    Folder {
        /// The path from the project.
        path: String,
    },
    /// What one file holds.
    File {
        /// The path from the project.
        path: String,
    },
}

/// What comes back.
#[derive(Clone, Debug, Eq, PartialEq, Serialize)]
#[serde(rename_all = "snake_case")]
pub enum Answer {
    /// The folder that was asked for.
    Folder(Listed),
    /// The file that was asked for.
    File(FileRead),
    /// Why nothing is given.
    Refused(Refusal),
}

/// The answer of the project to a question as it was sent.
pub fn answer(project: &Project, question: &[u8]) -> Answer {
    if question.len() > QUESTION_BYTES_MOST {
        return Answer::Refused(Refusal::Malformed);
    }

    let given = match serde_json::from_slice(question) {
        Ok(Question::Folder { path }) => project.list(&path).map(Answer::Folder),
        Ok(Question::File { path }) => project.read(&path).map(Answer::File),
        Err(_) => Err(Refusal::Malformed),
    };

    given.unwrap_or_else(Answer::Refused)
}
