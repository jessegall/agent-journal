//! Files by their name: a list made once beside them, kept right one entry at a time, and asked from then on.

use std::os::fd::OwnedFd;
use std::sync::atomic::{AtomicU64, Ordering};
use std::sync::{MutexGuard, PoisonError};
use std::time::{SystemTime, UNIX_EPOCH};

use rustix::fs::{AtFlags, Dir, FileType, Mode, openat, statat};
use serde::Serialize;

use crate::git::{changes_scope, is_checkout};
use crate::matching::{Match, Query};
use crate::names::{NAMES_DEPTH_MOST, NAMES_ENTRIES_MOST, NAMES_SLICE, Names};
use crate::place::{GIT, Place, is_closed};
use crate::project::{ENTRIES_MOST, FOLDER, OWN_NAMES, check_name};
use crate::{Project, Refusal};

/// The version of the question about names. A reader answers one that is newer with "not able".
pub const NAMES_VERSION: u32 = 1;

/// The most files of one answer.
pub const NAMES_ROWS_MOST: usize = 50;

/// The most bytes of what is typed.
pub const QUERY_BYTES_MOST: usize = 256;

/// The most bytes the rows of one answer take.
const ROWS_BYTES_MOST: usize = 60_000;

/// The bytes a row takes beside its path and marks.
const ROW_BYTES: usize = 32;

/// The bytes one mark takes.
const MARK_BYTES: usize = 6;

/// What is asked about names.
#[derive(Clone, Debug, Eq, PartialEq)]
pub struct Sought {
    /// The version of this question.
    pub version: u32,
    /// What was typed.
    pub query: String,
    /// The folder to stay in; the project with an empty path.
    pub folder: String,
    /// The folder a person is in, which goes first where two files answer as well.
    pub near: String,
    /// The files visited last, the latest first.
    pub recent: Vec<String>,
    /// Where the rows of an earlier answer ended.
    pub cursor: Option<String>,
    /// Whether dependencies and what is built are searched too.
    pub with_built: bool,
    /// Whether the list is made anew.
    pub again: bool,
}

/// One file that answers.
#[derive(Clone, Debug, Eq, PartialEq, Serialize)]
pub struct NamedFile {
    /// Its path from the project.
    pub path: String,
    /// The places of the typed letters in the path, counted as a browser counts a text.
    pub marks: Vec<usize>,
}

/// The files that answer.
#[derive(Clone, Debug, Eq, PartialEq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Found {
    /// The best first.
    pub files: Vec<NamedFile>,
    /// How many files answer after these.
    pub more: usize,
    /// Where the next rows begin, when there are more.
    pub next: Option<String>,
    /// How many files are listed so far.
    pub listed: usize,
    /// Whether the list is not whole yet; asking again goes on with it.
    pub is_reading: bool,
    /// Whether a limit left files out.
    pub is_cut: bool,
    /// Whether the cursor was of a list that changed, so these are the first rows again.
    pub is_restarted: bool,
}

/// The lists of a project: one without what is built, and one with it.
#[derive(Debug, Default)]
pub(crate) struct Lists {
    pub(crate) plain: Option<Names>,
    pub(crate) with_built: Option<Names>,
}

/// What tells the lists of one start of the program, and one list of it, from all others.
#[derive(Debug)]
pub(crate) struct Stamp {
    start: u128,
    made: AtomicU64,
}

impl Default for Stamp {
    fn default() -> Self {
        let start = SystemTime::now().duration_since(UNIX_EPOCH).map_or(0, |since| since.as_nanos());

        Self { start, made: AtomicU64::new(0) }
    }
}

impl Project {
    /// The files whose names answer what was typed. The first question starts the list, and each goes on with it for a
    /// while until it is whole.
    pub fn names(&self, sought: &Sought) -> Result<Found, Refusal> {
        if sought.version > NAMES_VERSION {
            return Err(Refusal::NotAble);
        }

        if sought.query.len() > QUERY_BYTES_MOST {
            return Err(Refusal::TooLarge);
        }

        Place::of(&sought.folder, &self.private_names)?;

        let mut lists = self.lists();
        let slot = if sought.with_built { &mut lists.with_built } else { &mut lists.plain };

        if sought.again {
            *slot = None;
        }

        let names = self.listed(slot, sought.with_built);

        Ok(self.page(names, sought))
    }

    /// Drops the lists, so the next search makes them anew.
    pub fn forget_names(&self) {
        *self.lists() = Lists::default();
    }

    /// Brings the entries at these paths up to what the disk has now. Nothing is done while there is no list.
    pub fn changed(&self, paths: &[String]) {
        let mut lists = self.lists();

        if paths.iter().any(|path| changes_scope(path)) {
            *lists = Lists::default();

            return;
        }

        let Lists { plain, with_built } = &mut *lists;

        for names in [plain, with_built].into_iter().flatten() {
            for path in paths {
                self.take_in(names, path);
            }
        }
    }

    /// How many entries the lists looked at.
    pub fn entries_looked_at(&self) -> usize {
        let lists = self.lists();

        [&lists.plain, &lists.with_built].into_iter().flatten().map(|names| names.looked).sum()
    }

    pub(crate) fn lists(&self) -> MutexGuard<'_, Lists> {
        // A list is whole after each change, so one a fault left behind is still right.
        self.lists.lock().unwrap_or_else(PoisonError::into_inner)
    }

    /// The list in this place, started when there is none, and gone on with for one slice.
    pub(crate) fn listed<'a>(&self, slot: &'a mut Option<Names>, with_built: bool) -> &'a mut Names {
        let names = slot.get_or_insert_with(|| {
            let mut names = Names::new(with_built);

            names.generation = self.stamp.made.fetch_add(1, Ordering::Relaxed) << 32;
            names
        });

        self.go_on(names);

        names
    }

    /// Lists folders until the slice is used up or none waits.
    fn go_on(&self, names: &mut Names) {
        let mut seen = 0;

        while seen < NAMES_SLICE {
            let Some(folder) = names.waiting.pop_front() else { break };

            seen += self.list_into(names, &folder) + 1;
        }
    }

    /// Takes the files of one folder into the list and lines its folders up; gives how many entries it looked at.
    fn list_into(&self, names: &mut Names, folder: &str) -> usize {
        let steps: Vec<String> = folder.split('/').filter(|step| !step.is_empty()).map(str::to_owned).collect();
        let Ok((open, entries)) = self.folder_at(&steps).and_then(|open| {
            if !folder.is_empty() && is_checkout(&open) {
                return Ok((open, None));
            }

            let entries = Dir::read_from(&open).map_err(|_| Refusal::Unreadable)?;

            Ok((open, Some(entries)))
        }) else {
            names.is_cut = true;

            return 0;
        };
        let Some(entries) = entries else { return 0 };

        names.load_ignores(folder, &open);

        let mut looked = 0;

        for (seen, found) in entries.enumerate() {
            if seen == ENTRIES_MOST + OWN_NAMES {
                names.is_cut = true;

                break;
            }

            if names.held >= NAMES_ENTRIES_MOST {
                names.is_cut = true;
                names.waiting.clear();

                break;
            }

            let Ok(found) = found else { continue };
            let Ok(name) = found.file_name().to_str() else { continue };

            if [".", "..", GIT].contains(&name) {
                continue;
            }

            names.held += 1;
            names.looked += 1;
            looked += 1;

            let path = if folder.is_empty() { name.to_owned() } else { format!("{folder}/{name}") };

            if is_closed(&path, &self.private_names) {
                continue;
            }

            let r#type = match found.file_type() {
                FileType::Unknown => statat(&open, name, AtFlags::SYMLINK_NOFOLLOW)
                    .map_or(FileType::Unknown, |status| FileType::from_raw_mode(status.st_mode)),
                known => known,
            };

            if names.leaves_out(&path, r#type == FileType::Directory) {
                continue;
            }

            match r#type {
                FileType::RegularFile => names.add(path),
                FileType::Directory if steps.len() + 1 < NAMES_DEPTH_MOST => names.waiting.push_back(path),
                FileType::Directory => names.is_cut = true,
                _ => {}
            }
        }

        looked
    }

    /// Brings one path of the list up to what the disk has.
    fn take_in(&self, names: &mut Names, path: &str) {
        let before = names.files.len();
        let found = Place::of(path, &self.private_names).ok().and_then(|place| {
            let (name, folders) = place.steps().split_last()?;
            let mut scope = Names::new(names.with_built);
            let folder = self.search_parent(folders, &mut scope).ok()?;
            let kind = self.type_in(&folder, name)?;

            (!scope.leaves_out(path, kind == FileType::Directory)).then_some(kind)
        });

        names.remove_below(path);
        names.waiting.retain(|folder| folder != path && !inside(path, folder));

        match found {
            Some(FileType::RegularFile) => names.add(path.to_owned()),
            Some(FileType::Directory) => {
                names.remove(path);
                names.waiting.push_back(path.to_owned());
            }
            _ => names.remove(path),
        }

        names.held = names.held.saturating_sub(before.saturating_sub(names.files.len()));
    }

    /// Opens a parent inside the search scope, checking each ancestor before descending.
    pub(crate) fn search_parent(&self, steps: &[String], scope: &mut Names) -> Result<OwnedFd, Refusal> {
        let mut folder = self.folder_at(&[])?;
        let mut path = String::new();
        scope.load_ignores(&path, &folder);

        for step in steps {
            if !path.is_empty() {
                path.push('/');
            }

            path.push_str(step);

            if scope.leaves_out(&path, true) {
                return Err(Refusal::Missing);
            }

            check_name(&folder, step)?;
            folder = openat(&folder, step.as_str(), FOLDER, Mode::empty()).map_err(|_| Refusal::Missing)?;

            if is_checkout(&folder) {
                return Err(Refusal::Missing);
            }

            scope.load_ignores(&path, &folder);
        }

        Ok(folder)
    }

    /// What stands in the folder under exactly this name, which a disk that knows no case would not tell by itself.
    fn type_in(&self, folder: &OwnedFd, name: &str) -> Option<FileType> {
        let mut entries = Dir::read_from(folder).ok()?.take(ENTRIES_MOST + OWN_NAMES);

        entries
            .find(|found| found.as_ref().is_ok_and(|entry| entry.file_name().to_bytes() == name.as_bytes()))?
            .ok()?;

        let status = statat(folder, name, AtFlags::SYMLINK_NOFOLLOW).ok()?;

        Some(FileType::from_raw_mode(status.st_mode))
    }

    /// Whether a file of the list is still there as a file.
    fn is_still_file(&self, path: &str) -> bool {
        let mut steps: Vec<String> = path.split('/').map(str::to_owned).collect();
        let Some(name) = steps.pop() else { return false };

        self.folder_at(&steps).is_ok_and(|folder| {
            statat(&folder, name.as_str(), AtFlags::SYMLINK_NOFOLLOW)
                .is_ok_and(|status| FileType::from_raw_mode(status.st_mode) == FileType::RegularFile)
        })
    }

    /// The rows the question asks for, each looked at once more so a file that went meanwhile is not given.
    fn page(&self, names: &mut Names, sought: &Sought) -> Found {
        let (from, is_restarted) = self.from(names, sought.cursor.as_deref());
        let found = ranked(names, sought);
        let total = found.len();
        let is_reading = !names.waiting.is_empty();
        let mut files = Vec::new();
        let mut gone = Vec::new();
        let mut bytes = 0;
        let mut has_more = false;

        for (path, matched) in found.into_iter().skip(from) {
            bytes += path.len() + matched.marks.len() * MARK_BYTES + ROW_BYTES;

            if files.len() == NAMES_ROWS_MOST || bytes > ROWS_BYTES_MOST {
                has_more = true;

                break;
            }

            if self.is_still_file(&path) {
                files.push(NamedFile { marks: in_utf16(&path, &matched.marks), path: path.into() });
            } else {
                gone.push(path);
            }
        }

        let gone_count = gone.len();

        for path in gone {
            names.remove(&path);
        }

        let next = (has_more && !is_reading)
            .then(|| format!("{}.{}.{}", self.stamp.start, names.generation, from + files.len()));

        let more = total.saturating_sub(from + files.len() + gone_count);

        Found { files, more, next, listed: names.files.len(), is_reading, is_cut: names.is_cut, is_restarted }
    }

    /// The first row of the cursor, and whether it is of another list than this one.
    fn from(&self, names: &Names, cursor: Option<&str>) -> (usize, bool) {
        let Some(cursor) = cursor else { return (0, false) };
        let list = format!("{}.{}.", self.stamp.start, names.generation);
        let from = cursor.strip_prefix(&list).and_then(|from| from.parse().ok());

        from.map_or((0, true), |from| (from, false))
    }
}

/// The files that answer, the best first.
fn ranked(names: &Names, sought: &Sought) -> Vec<(Box<str>, Match)> {
    let Some(query) = Query::of(&sought.query) else { return Vec::new() };
    let mut found: Vec<(Box<str>, Match)> = names
        .files
        .iter()
        .filter(|path| sought.folder.is_empty() || inside(&sought.folder, path))
        .filter_map(|path| Some((path.clone(), query.matches(path)?)))
        .collect();

    found.sort_by_cached_key(|(path, matched)| {
        let visited = sought.recent.iter().position(|recent| **recent == **path).unwrap_or(usize::MAX);
        let near = (!sought.near.is_empty()).then_some(sought.near.as_str());

        (matched.tier, matched.gaps, matched.is_other_case, priority(path, near), visited, path.len(), path.clone())
    });

    found
}

/// Whether a path is below this folder.
pub(crate) fn inside(folder: &str, path: &str) -> bool {
    !folder.is_empty() && path.strip_prefix(folder).is_some_and(|rest| rest.starts_with('/'))
}

/// The open file's folder comes first, then other source, then tests.
pub(crate) fn priority(path: &str, near: Option<&str>) -> usize {
    let (parent, name) = path.rsplit_once('/').unwrap_or(("", path));

    if near.is_some_and(|near| parent == near || inside(near, path)) {
        return 0;
    }

    let test_folder = parent.split('/').any(|step| matches!(step, "test" | "tests" | "__tests__"));
    let test_name = name.contains(".test.") || name.contains(".spec.") || name.contains("_test.");

    if test_folder || test_name { 2 } else { 1 }
}

/// Places counted in letters, counted as a browser does.
fn in_utf16(path: &str, marks: &[usize]) -> Vec<usize> {
    let mut units = 0;
    let mut places = Vec::with_capacity(marks.len());

    for (at, sign) in path.chars().enumerate() {
        if marks.contains(&at) {
            places.push(units);
        }

        units += sign.len_utf16();
    }

    places
}
