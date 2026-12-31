//! Reads one folder or one file of a project. It writes nothing, starts nothing, follows no link and gives nothing
//! private.

mod content;
mod picture;
mod place;
mod project;
mod question;
mod serving;

pub use place::Place;
pub use project::{ENTRIES_MOST, Entry, EntryType, FileRead, Listed, PICTURE_BYTES_MOST, Project, TEXT_BYTES_MOST};
pub use question::{Answer, QUESTION_BYTES_MOST, Question, answer};
pub use serving::serve;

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
}
