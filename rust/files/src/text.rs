//! A word or line of text in the files of a project, read a slice at a time. It keeps no index and no text.

use serde::Serialize;

use crate::names::Names;
use crate::place::Place;
use crate::search::Lists;
use crate::{FileRead, Project, Refusal};

/// The most files one question reads.
pub const TEXT_FILES_SLICE: usize = 500;

/// The most bytes of text one question reads.
pub const TEXT_BYTES_SLICE: usize = 8 * 1024 * 1024;

/// The most matching lines of one answer.
pub const TEXT_ROWS_MOST: usize = 50;

/// The most bytes of what is searched for.
pub const TEXT_QUERY_BYTES_MOST: usize = 512;

/// The most bytes of the line shown with a match, and how many of them stand before the first one.
const PREVIEW_BYTES: usize = 320;
const PREVIEW_LEAD: usize = 80;

/// The most bytes the rows of one answer take.
const ROWS_BYTES_MOST: usize = 60_000;

/// What is asked about text.
#[derive(Clone, Debug, Eq, PartialEq)]
pub struct SoughtText {
    /// The version of this question.
    pub version: u32,
    /// The text, as it stands on one line.
    pub query: String,
    /// The folder to stay in; the project with an empty path.
    pub folder: String,
    /// Whether capitals have to be the same.
    pub match_case: bool,
    /// Whether the text has to stand as whole words.
    pub whole_words: bool,
    /// Where an earlier answer ended.
    pub cursor: Option<String>,
    /// Whether dependencies and what is built are searched too.
    pub with_built: bool,
}

/// One line that holds the text.
#[derive(Clone, Debug, Eq, PartialEq, Serialize)]
pub struct TextMatch {
    /// The file.
    pub path: String,
    /// The line, counted from one.
    pub line: usize,
    /// The line or the part of it around the first match.
    pub text: String,
    /// The first and the last place of each match in that text, counted as a browser counts.
    pub marks: Vec<usize>,
}

/// What a slice of the search found.
#[derive(Clone, Debug, Default, Eq, PartialEq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Matched {
    /// The matching lines of this slice.
    pub matches: Vec<TextMatch>,
    /// Where the search goes on; none once every file is read.
    pub next: Option<String>,
    /// How many files lie before that place.
    pub searched: usize,
    /// How many files are searched in all, as far as they are listed.
    pub total: usize,
    /// How many files of this slice were too large or no text.
    pub skipped: usize,
    /// Whether the list of files is not whole yet.
    pub is_reading: bool,
    /// Whether a limit left files out.
    pub is_cut: bool,
}

impl Project {
    /// The next lines that hold the text: from the place of the cursor, for as many files as one slice reads.
    pub fn text(&self, sought: &SoughtText) -> Result<Matched, Refusal> {
        if sought.version > crate::NAMES_VERSION {
            return Err(Refusal::NotAble);
        }

        if sought.query.len() > TEXT_QUERY_BYTES_MOST {
            return Err(Refusal::TooLarge);
        }

        if sought.query.is_empty() || sought.query.contains(['\n', '\r']) {
            return Err(Refusal::Malformed);
        }

        Place::of(&sought.folder, &self.private_names)?;

        let mut lists = self.lists();
        let Lists { plain, with_built } = &mut *lists;
        let slot = if sought.with_built { with_built } else { plain };
        let names = self.listed(slot, sought.with_built);

        Ok(self.slice(names, sought))
    }

    fn slice(&self, names: &Names, sought: &SoughtText) -> Matched {
        let is_reading = !names.waiting.is_empty();
        let mut found = Matched { is_reading, is_cut: names.is_cut, ..Matched::default() };

        // The files are searched in their order, so the list has to be whole first.
        if is_reading {
            found.next = sought.cursor.clone();
            found.total = names.files.len();

            return found;
        }

        let (mut line, start) =
            sought.cursor.as_deref().and_then(|cursor| cursor.split_once(':')).map_or((0, ""), |(line, path)| {
                (line.parse().unwrap_or(0), path)
            });
        let folder = format!("{}/", sought.folder);
        let is_in = |path: &str| sought.folder.is_empty() || path.starts_with(&folder);
        let needle = Needle::of(sought);
        let (mut files, mut bytes, mut size) = (0, 0, 0);

        found.total = names.files.iter().filter(|path| is_in(path)).count();
        found.searched = names.files.iter().filter(|path| is_in(path) && ***path < *start).count();

        for path in names.files.range(Box::<str>::from(start)..).filter(|path| is_in(path)) {
            if files == TEXT_FILES_SLICE || bytes >= TEXT_BYTES_SLICE {
                found.next = Some(format!("0:{path}"));

                break;
            }

            files += 1;

            match self.read(path) {
                Ok(FileRead::Text { text, .. }) => {
                    bytes += text.len();

                    let after = if &**path == start { line } else { 0 };

                    for (number, row) in text.lines().enumerate().skip(after) {
                        let Some(matched) = needle.matched(path, number + 1, row) else { continue };

                        size += matched.text.len() + matched.path.len() + matched.marks.len() * 6;

                        if found.matches.len() == TEXT_ROWS_MOST || size > ROWS_BYTES_MOST {
                            found.next = Some(format!("{number}:{path}"));

                            return found;
                        }

                        found.matches.push(matched);
                    }
                }
                Err(Refusal::TooLarge | Refusal::Binary) | Ok(FileRead::Picture { .. }) => found.skipped += 1,
                Err(_) => {}
            }

            line = 0;
            found.searched += 1;
        }

        found
    }
}

/// What is looked for, made ready once.
struct Needle {
    signs: Vec<char>,
    match_case: bool,
    whole_words: bool,
}

impl Needle {
    fn of(sought: &SoughtText) -> Self {
        let signs = sought.query.chars().map(|sign| spelled(sign, sought.match_case)).collect();

        Self { signs, match_case: sought.match_case, whole_words: sought.whole_words }
    }

    /// The row for this line, when it holds the text.
    fn matched(&self, path: &str, line: usize, row: &str) -> Option<TextMatch> {
        let signs: Vec<char> = row.chars().collect();
        let small: Vec<char> = signs.iter().map(|sign| spelled(*sign, self.match_case)).collect();
        let mut places = Vec::new();
        let mut from = 0;

        while let Some(at) = small.get(from..).and_then(|rest| {
            rest.windows(self.signs.len()).position(|window| window == self.signs.as_slice())
        }) {
            let start = from + at;
            let end = start + self.signs.len();

            if !self.whole_words || (ends_word(&signs, start.checked_sub(1)) && ends_word(&signs, Some(end))) {
                places.push((start, end));
            }

            from = end;
        }

        let first = places.first()?.0;

        Some(preview(path, line, &signs, first, &places))
    }
}

fn spelled(sign: char, match_case: bool) -> char {
    if match_case { sign } else { sign.to_lowercase().next().unwrap_or(sign) }
}

/// Whether no word goes on at this place.
fn ends_word(signs: &[char], at: Option<usize>) -> bool {
    at.and_then(|at| signs.get(at)).is_none_or(|sign| !sign.is_alphanumeric() && *sign != '_')
}

/// The part of the line around the first match, without the space it begins with.
fn preview(path: &str, line: usize, signs: &[char], first: usize, places: &[(usize, usize)]) -> TextMatch {
    let indent = signs.iter().take_while(|sign| sign.is_whitespace()).count();
    let from = if first > indent + PREVIEW_LEAD { first - PREVIEW_LEAD } else { indent.min(first) };
    let mut text = String::new();
    let mut units = Vec::new();
    let mut count = 0;

    for sign in signs.iter().skip(from) {
        if text.len() + sign.len_utf8() > PREVIEW_BYTES {
            break;
        }

        units.push(count);
        count += sign.len_utf16();
        text.push(*sign);
    }

    let at = |place: usize| units.get(place - from).copied().unwrap_or(count);
    let marks = places
        .iter()
        .filter(|(start, _)| *start >= from && *start - from < units.len())
        .flat_map(|(start, end)| [at(*start), at(*end)])
        .collect();

    TextMatch { path: path.to_owned(), line, text, marks }
}
