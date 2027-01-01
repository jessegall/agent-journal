//! Reads the listed files of a project one after another, for as many as one answer may take.

use crate::names::Names;
use crate::search::{inside, priority};
use crate::{FileRead, Project, Refusal};

/// The most files one question reads.
pub const FILES_SLICE: usize = 500;

/// The most bytes of text one question reads.
pub const BYTES_SLICE: usize = 8 * 1024 * 1024;

/// What came of looking at one file.
pub(crate) enum Step {
    /// It is done with, and cost little or much.
    Done { is_heavy: bool },
    /// The answer is full; the file goes on after this many of what it holds.
    Full(usize),
}

/// How far a slice came.
#[derive(Default)]
pub(crate) struct Reached {
    /// Where the next slice begins; none once every file is read.
    pub(crate) next: Option<String>,
    /// How many files lie before that place.
    pub(crate) searched: usize,
    /// How many files are read in all, as far as they are listed.
    pub(crate) total: usize,
    /// How many files of this slice were too large or no text.
    pub(crate) skipped: usize,
}

/// Which files of the list are read, and from where.
pub(crate) struct Slice<'a> {
    /// The folder to stay in; the project with an empty path.
    pub(crate) folder: &'a str,
    /// The open file's folder, when the search starts from a file.
    pub(crate) near: Option<&'a str>,
    /// Where an earlier slice ended.
    pub(crate) cursor: Option<&'a str>,
    /// How the names of the files may end; none for every file.
    pub(crate) endings: &'a [&'a str],
    /// The most heavy files of one slice.
    pub(crate) heavy_most: usize,
}

impl Project {
    /// Hands each file of the slice to the visitor, with how many of what it holds were given before.
    pub(crate) fn each_file(
        &self,
        names: &Names,
        slice: &Slice<'_>,
        mut visit: impl FnMut(&str, &str, usize) -> Step,
    ) -> Reached {
        let (mut skip, start) = slice
            .cursor
            .and_then(|cursor| cursor.split_once(':'))
            .map_or((0, ""), |(skip, path)| (skip.parse().unwrap_or(0), path));
        let is_in = |path: &str| {
            (slice.folder.is_empty() || inside(slice.folder, path))
                && (slice.endings.is_empty() || slice.endings.iter().any(|ending| path.ends_with(ending)))
        };
        let mut groups = [Vec::new(), Vec::new(), Vec::new()];

        for path in names.files.iter().filter(|path| is_in(path)) {
            if let Some(paths) = groups.get_mut(priority(path, slice.near)) {
                paths.push(path.as_ref());
            }
        }

        let start_priority = if start.is_empty() { 0 } else { priority(start, slice.near) };
        let total = groups.iter().map(Vec::len).sum();
        let searched = groups.iter().take(start_priority).map(Vec::len).sum::<usize>()
            + groups.get(start_priority).map_or(0, |paths| paths.partition_point(|path| *path < start));
        let (mut files, mut bytes, mut heavy) = (0, 0, 0);
        let mut reached = Reached { total, searched, ..Reached::default() };

        for path in groups.into_iter().flatten().skip(searched) {
            if files == FILES_SLICE || bytes >= BYTES_SLICE || heavy >= slice.heavy_most {
                reached.next = Some(format!("0:{path}"));

                break;
            }

            files += 1;

            match self.read(path) {
                Ok(FileRead::Text { text, .. }) => {
                    bytes += text.len();

                    let after = if path == start { skip } else { 0 };

                    match visit(path, &text, after) {
                        Step::Done { is_heavy } => heavy += usize::from(is_heavy),
                        Step::Full(given) => {
                            reached.next = Some(format!("{given}:{path}"));

                            return reached;
                        }
                    }
                }
                Err(Refusal::TooLarge | Refusal::Binary) | Ok(FileRead::Picture { .. }) => reached.skipped += 1,
                Err(_) => {}
            }

            skip = 0;
            reached.searched += 1;
        }

        reached
    }
}
