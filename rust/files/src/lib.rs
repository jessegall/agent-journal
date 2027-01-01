//! Reads one folder or one file of a project, or finds its files by name. It writes nothing, starts nothing, follows
//! no link and gives nothing private.

mod content;
mod deadline;
mod git;
mod matching;
mod names;
mod parser;
mod picture;
mod place;
mod project;
mod question;
mod search;
mod serving;
mod slice;
pub mod symbols;
mod text;
mod usages;

pub use deadline::{ANSWER_LIMIT, within};
pub use names::{NAMES_BYTES_MOST, NAMES_DEPTH_MOST, NAMES_ENTRIES_MOST, NAMES_SLICE};
pub use parser::{PARSE_ARGUMENT, PARSE_WAIT, ParserProgram, parse_names};
pub use place::Place;
pub use project::{ENTRIES_MOST, Entry, EntryType, FileRead, Listed, PICTURE_BYTES_MOST, Project, TEXT_BYTES_MOST};
pub use question::{Answer, QUESTION_BYTES_MOST, Question, answer};
pub use search::{Found, NAMES_ROWS_MOST, NAMES_VERSION, NamedFile, QUERY_BYTES_MOST, Sought};
pub use serving::serve;
pub use slice::FILES_SLICE;
pub use text::{Matched, SoughtText, TEXT_QUERY_BYTES_MOST, TEXT_ROWS_MOST, TextMatch};
pub use usages::{SoughtUsages, Usage, Usages};

use serde::Serialize;

/// Why something is not given.
#[derive(Clone, Copy, Debug, Eq, PartialEq, Serialize)]
#[serde(rename_all = "snake_case")]
pub enum Refusal {
    /// The question cannot be read, or its path is none inside a project.
    Malformed,
    /// Its name or what it holds is private.
    Private,
    /// It is a link, or lies behind one.
    Link,
    /// It is not there, or is something else than was asked for.
    Missing,
    /// It has more bytes than are read.
    TooLarge,
    /// It is neither text nor a picture that is shown.
    Binary,
    /// The disk refused.
    Unreadable,
    /// This reader is older than the question.
    NotAble,
}
