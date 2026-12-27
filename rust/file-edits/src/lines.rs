//! The lines that differ between two texts of a file, as the journal shows them.

use std::time::Duration;

use serde::Serialize;
use similar::{Algorithm, ChangeTag, TextDiff};

/// How many lines that stayed the same stand around a change.
const CONTEXT: usize = 3;

/// The most lines that are shown of one file. All of them count in its totals.
const LINES_MOST: usize = 600;

/// The most characters that are shown of one line.
const CHARACTERS_MOST: usize = 400;

/// How long the search for the shortest difference of one file may take. After that a longer one is given.
const PATIENCE: Duration = Duration::from_secs(2);

/// What happened to a line.
#[derive(Clone, Copy, Debug, PartialEq, Eq, Serialize)]
#[serde(rename_all = "lowercase")]
pub enum LineType {
    /// It came in.
    Add,
    /// It went out.
    Del,
    /// It stayed, and stands beside a change.
    Context,
}

impl From<ChangeTag> for LineType {
    fn from(tag: ChangeTag) -> Self {
        match tag {
            ChangeTag::Insert => Self::Add,
            ChangeTag::Delete => Self::Del,
            ChangeTag::Equal => Self::Context,
        }
    }
}

/// One line of the difference.
#[derive(Clone, Debug, PartialEq, Eq, Serialize)]
pub struct Line {
    /// What happened to it.
    pub r#type: LineType,
    /// Its text, without the end of the line.
    pub text: String,
}

/// The difference between two texts of a file.
#[derive(Debug, PartialEq, Eq, Serialize)]
pub struct ChangedLines {
    /// How many lines came in.
    pub added: usize,
    /// How many lines went out.
    pub removed: usize,
    /// The first lines of it, in the order of the file.
    pub entries: Vec<Line>,
}

impl ChangedLines {
    /// The lines that differ between the text a file had and the text it has now.
    pub fn between(before: &str, after: &str) -> Self {
        Self::between_within(PATIENCE, before, after)
    }

    /// The lines that differ, with a search that takes no longer than what is left of the time.
    pub fn between_within(left: Duration, before: &str, after: &str) -> Self {
        let patience = left.min(PATIENCE);
        let difference = TextDiff::configure().algorithm(Algorithm::Myers).timeout(patience).diff_lines(before, after);
        let mut lines = Self { added: 0, removed: 0, entries: Vec::new() };

        for operation in difference.grouped_ops(CONTEXT).iter().flatten() {
            for change in difference.iter_changes(operation) {
                lines.push(change.tag().into(), change.value());
            }
        }

        lines
    }

    /// Counts the line, and keeps it while there is room.
    fn push(&mut self, r#type: LineType, text: &str) {
        match r#type {
            LineType::Add => self.added += 1,
            LineType::Del => self.removed += 1,
            LineType::Context => {}
        }

        if self.entries.len() < LINES_MOST {
            let text = text.trim_end_matches(['\n', '\r']).chars().take(CHARACTERS_MOST).collect();

            self.entries.push(Line { r#type, text });
        }
    }
}
