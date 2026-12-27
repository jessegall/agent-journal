//! The report of the files a command changed: as it comes from where the files are, and as the journal records it.

use std::time::{Duration, Instant};

use serde::{Deserialize, Serialize};

use crate::lines::ChangedLines;

/// The most files of one report, as many as the scan puts in one.
const FILES_MOST: usize = 32;

/// How long the search for the differences of a whole report may take.
const PATIENCE: Duration = Duration::from_secs(10);

/// The files a command changed, each with its text before and after.
#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Report {
    /// The report's own id, the same each time it is sent, by which PHP records it once.
    #[serde(default)]
    id: Option<String>,
    /// The folder the paths stand in.
    folder: String,
    /// The driver's own id of the command; none for a look at the folder that belongs to no command.
    #[serde(default)]
    call: Option<String>,
    files: Vec<ChangedFile>,
}

/// A file that was made, changed or deleted.
#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
struct ChangedFile {
    path: String,
    r#type: ChangeType,
    /// Its text before the command; empty for a new file and for one that holds no text.
    #[serde(default)]
    before: String,
    /// Its text after the command; empty for a deleted file and for one that holds no text.
    #[serde(default)]
    after: String,
}

/// What happened to a file.
#[derive(Clone, Copy, Deserialize, Serialize)]
#[serde(rename_all = "lowercase")]
enum ChangeType {
    Create,
    Update,
    Delete,
}

/// The files a command changed, each with the lines that differ.
#[derive(Serialize)]
pub struct FileEdits {
    #[serde(skip_serializing_if = "Option::is_none")]
    id: Option<String>,
    folder: String,
    #[serde(skip_serializing_if = "Option::is_none")]
    call: Option<String>,
    changes: Vec<FileEdit>,
}

/// One changed file with the lines that differ.
#[derive(Serialize)]
struct FileEdit {
    path: String,
    r#type: ChangeType,
    #[serde(flatten)]
    lines: ChangedLines,
}

impl Report {
    /// The report with the lines of each file worked out; none when it names too many files.
    pub fn into_edits(self) -> Option<FileEdits> {
        if self.files.len() > FILES_MOST {
            return None;
        }

        let end = Instant::now() + PATIENCE;
        let changes = self.files.into_iter().map(|file| file.into_edit(end)).collect();

        Some(FileEdits { id: self.id, folder: self.folder, call: self.call, changes })
    }
}

impl ChangedFile {
    /// The file with its lines, searched for until the time at most.
    fn into_edit(self, end: Instant) -> FileEdit {
        let left = end.saturating_duration_since(Instant::now());
        let lines = ChangedLines::between_within(left, &self.before, &self.after);

        FileEdit { path: self.path, r#type: self.r#type, lines }
    }
}
