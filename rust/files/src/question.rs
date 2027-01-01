//! The questions that can be asked of a project, as they come over a connection.

use serde::{Deserialize, Serialize};

use crate::{FileRead, Found, Listed, Matched, Project, Refusal, Sought, SoughtText, SoughtUsages, Usages};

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
    /// Which files have a name that answers.
    Names {
        /// The version of this question.
        version: u32,
        /// What was typed.
        query: String,
        /// The folder to stay in.
        #[serde(default)]
        folder: String,
        /// The folder a person is in.
        #[serde(default)]
        near: String,
        /// The files visited last.
        #[serde(default)]
        recent: Vec<String>,
        /// Where an earlier answer ended.
        #[serde(default)]
        cursor: Option<String>,
        /// Whether dependencies and what is built are searched too.
        #[serde(default)]
        with_built: bool,
        /// Whether the list is made anew.
        #[serde(default)]
        again: bool,
    },
    /// Which lines of the files hold a text.
    Text {
        /// The version of this question.
        version: u32,
        /// The text.
        query: String,
        /// The folder to stay in.
        #[serde(default)]
        folder: String,
        /// Whether capitals have to be the same.
        #[serde(default)]
        match_case: bool,
        /// Whether the text stands as whole words.
        #[serde(default)]
        whole_words: bool,
        /// Where an earlier answer ended.
        #[serde(default)]
        cursor: Option<String>,
        /// Whether dependencies and what is built are searched too.
        #[serde(default)]
        with_built: bool,
        /// How the names of the files end.
        #[serde(default)]
        ending: String,
    },
    /// Where the name at a place of a file is declared and used.
    Usages {
        /// The version of this question.
        version: u32,
        /// The file the name stands in.
        path: String,
        /// Its line, counted from one.
        line: usize,
        /// Its place in the line, counted as a browser counts a text.
        column: usize,
        /// Which of the meanings is asked, when the name has more than one.
        #[serde(default)]
        choice: usize,
        /// Where an earlier answer ended.
        #[serde(default)]
        cursor: Option<String>,
    },
    /// That these paths were written, renamed or removed.
    Changed {
        /// The paths from the project.
        paths: Vec<String>,
        /// Whether changes went unnoticed, so the lists are made anew.
        #[serde(default)]
        is_lost: bool,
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
    /// The files that answer.
    Names(Found),
    /// The lines that hold a text.
    Text(Matched),
    /// Where a name is declared and used.
    Usages(Usages),
    /// That the changes are taken in.
    Noted,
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
        Ok(Question::Names { version, query, folder, near, recent, cursor, with_built, again }) => {
            let sought = Sought { version, query, folder, near, recent, cursor, with_built, again };

            project.names(&sought).map(Answer::Names)
        }
        Ok(Question::Text { version, query, folder, match_case, whole_words, cursor, with_built, ending }) => {
            let sought = SoughtText { version, query, folder, match_case, whole_words, cursor, with_built, ending };

            project.text(&sought).map(Answer::Text)
        }
        Ok(Question::Usages { version, path, line, column, choice, cursor }) => {
            let sought = SoughtUsages { version, path, line, column, choice, cursor };

            project.usages(&sought).map(Answer::Usages)
        }
        Ok(Question::Changed { paths, is_lost }) => {
            if is_lost {
                project.forget_names();
            }

            project.changed(&paths);

            Ok(Answer::Noted)
        }
        Err(_) => Err(Refusal::Malformed),
    };

    given.unwrap_or_else(Answer::Refused)
}
