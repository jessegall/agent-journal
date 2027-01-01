//! The folder of a project, held open: everything is reached from it step by step, and no step is a link.

use std::fs::File;
use std::io::Read;
use std::os::fd::OwnedFd;
use std::path::Path;
use std::sync::Mutex;
use std::sync::atomic::{AtomicUsize, Ordering};

use base64::Engine as _;
use base64::engine::general_purpose::STANDARD;
use rustix::fs::{AtFlags, Dir, FileType, Mode, OFlags, fstat, open, openat, statat};
use rustix::io::Errno;
use serde::Serialize;
use sha2::{Digest, Sha256};

use crate::content::is_private_text;
use crate::parser::ParserProgram;
use crate::picture::{can_be_shown, media_of};
use crate::place::GIT;
use crate::search::{Lists, Stamp};
use crate::{Place, Refusal};

/// The most entries of one folder that are looked at.
pub const ENTRIES_MOST: usize = 2_000;

/// The names every folder has for itself and the one above it.
pub(crate) const OWN_NAMES: usize = 2;

/// The most bytes of a text.
pub const TEXT_BYTES_MOST: u64 = 2_000_000;

/// The most bytes of a picture.
pub const PICTURE_BYTES_MOST: u64 = 2_000_000;

/// How a folder on the way is opened: only a folder, and never through a link.
pub(crate) const FOLDER: OFlags =
    OFlags::RDONLY.union(OFlags::DIRECTORY).union(OFlags::NOFOLLOW).union(OFlags::CLOEXEC);

/// How a file is opened: never through a link, and without waiting for the other end of a pipe.
pub(crate) const FILE: OFlags = OFlags::RDONLY.union(OFlags::NOFOLLOW).union(OFlags::NONBLOCK).union(OFlags::CLOEXEC);

/// What something in a folder is.
#[derive(Clone, Copy, Debug, Eq, Ord, PartialEq, PartialOrd, Serialize)]
#[serde(rename_all = "snake_case")]
pub enum EntryType {
    /// A folder.
    Folder,
    /// A file.
    File,
    /// A link, which is not followed.
    Link,
}

/// Something in a folder.
#[derive(Clone, Debug, Eq, PartialEq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Entry {
    /// Its name.
    pub name: String,
    /// What it is.
    pub r#type: EntryType,
    /// Whether it is private, and so never opens.
    pub is_private: bool,
}

/// What is in one folder.
#[derive(Clone, Debug, Eq, PartialEq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Listed {
    /// The folders first, then the rest, each by name.
    pub entries: Vec<Entry>,
    /// Whether the folder holds more than is given.
    pub is_cut: bool,
}

/// What is in one file.
#[derive(Clone, Debug, Eq, PartialEq, Serialize)]
#[serde(tag = "type", rename_all = "snake_case")]
pub enum FileRead {
    /// A text.
    Text {
        /// The SHA-256 of its bytes.
        version: String,
        /// The text.
        text: String,
    },
    /// A picture.
    Picture {
        /// The SHA-256 of its bytes.
        version: String,
        /// Its type, such as `image/png`.
        media: &'static str,
        /// Its bytes in base64.
        content: String,
    },
}

/// A project that can be read.
#[derive(Debug)]
pub struct Project {
    root: OwnedFd,
    pub(crate) private_names: Vec<String>,
    pub(crate) lists: Mutex<Lists>,
    pub(crate) stamp: Stamp,
    opened: AtomicUsize,
    pub(crate) parser: Option<ParserProgram>,
    pub(crate) parsers: AtomicUsize,
    pub(crate) files_parsed: AtomicUsize,
}

impl Project {
    /// Opens the folder of a project, which has to be there and be no link itself. The names are private in it beside those
    /// that always are.
    pub fn open(folder: &Path, private_names: Vec<String>) -> Result<Self, Refusal> {
        let root = open(folder, FOLDER, Mode::empty()).map_err(refusal_of)?;

        let (lists, stamp, opened, parsers, files_parsed) = Default::default();
        let parser = ParserProgram::own();

        Ok(Self { root, private_names, lists, stamp, opened, parser, parsers, files_parsed })
    }

    /// What is in the folder at this path, itself alone and none of what its folders hold.
    pub fn list(&self, path: &str) -> Result<Listed, Refusal> {
        let place = self.place(path)?;
        let folder = self.folder_at(place.steps())?;
        let mut entries = Vec::new();
        let mut is_cut = false;

        for (seen, found) in Dir::read_from(&folder).map_err(refusal_of)?.enumerate() {
            let found = found.map_err(refusal_of)?;

            // Also what is not shown counts, so a folder never takes longer than its limit.
            if seen == ENTRIES_MOST + OWN_NAMES {
                is_cut = true;

                break;
            }

            // A name that is no text could not be asked for either.
            let Ok(name) = found.file_name().to_str() else { continue };

            if [".", "..", GIT].contains(&name) {
                continue;
            }

            let r#type = match found.file_type() {
                FileType::Unknown => statat(&folder, name, AtFlags::SYMLINK_NOFOLLOW)
                    .map_or(FileType::Unknown, |status| FileType::from_raw_mode(status.st_mode)),
                known => known,
            };

            if let Some(r#type) = shown_type(r#type) {
                let is_private = place.holds_private(name, &self.private_names);

                entries.push(Entry { name: name.to_owned(), r#type, is_private });
            }
        }

        entries.sort_by_cached_key(|entry| {
            (entry.r#type != EntryType::Folder, entry.name.to_lowercase(), entry.name.clone())
        });

        Ok(Listed { entries, is_cut })
    }

    /// Has this program parse in place of the one running.
    pub fn parsing_with(mut self, program: ParserProgram) -> Self {
        self.parser = Some(program);
        self
    }

    /// How many programs were started to parse, and how many files they were sent.
    pub fn parsed_so_far(&self) -> (usize, usize) {
        (self.parsers.load(Ordering::Relaxed), self.files_parsed.load(Ordering::Relaxed))
    }

    /// How many files were opened.
    pub fn files_opened(&self) -> usize {
        self.opened.load(Ordering::Relaxed)
    }

    /// The file at this path.
    pub fn read(&self, path: &str) -> Result<FileRead, Refusal> {
        let place = self.place(path)?;
        let (name, folders) = place.steps().split_last().ok_or(Refusal::Missing)?;
        let folder = self.folder_at(folders)?;

        check_name(&folder, name)?;
        self.opened.fetch_add(1, Ordering::Relaxed);

        let file = openat(&folder, name.as_str(), FILE, Mode::empty()).map_err(refusal_of)?;
        let status = fstat(&file).map_err(refusal_of)?;

        // Looked at once it is open, so nothing can take its place in between.
        if FileType::from_raw_mode(status.st_mode) != FileType::RegularFile {
            return Err(Refusal::Missing);
        }

        let mut bytes = Vec::new();

        // One byte more than is given, so a file that grows meanwhile is still found too large.
        File::from(file).take(PICTURE_BYTES_MOST + 1).read_to_end(&mut bytes).map_err(|_| Refusal::Unreadable)?;

        given(bytes)
    }

    fn place(&self, path: &str) -> Result<Place, Refusal> {
        Place::of(path, &self.private_names)
    }

    pub(crate) fn folder_at(&self, steps: &[String]) -> Result<OwnedFd, Refusal> {
        let mut folder = openat(&self.root, ".", FOLDER, Mode::empty()).map_err(refusal_of)?;

        for step in steps {
            check_name(&folder, step)?;

            folder = match openat(&folder, step.as_str(), FOLDER, Mode::empty()) {
                Ok(next) => next,
                Err(refused) => return Err(self.why_no_folder(&folder, step, refused)),
            };
        }

        Ok(folder)
    }

    /// Some systems say of a link only that it is no folder, so it is looked at itself.
    fn why_no_folder(&self, folder: &OwnedFd, step: &str, refused: Errno) -> Refusal {
        let is_link = statat(folder, step, AtFlags::SYMLINK_NOFOLLOW)
            .is_ok_and(|status| FileType::from_raw_mode(status.st_mode) == FileType::Symlink);

        if is_link { Refusal::Link } else { refusal_of(refused) }
    }
}

/// Lets a name pass that every disk reads as it is written. One a disk may take for another name has to stand in the
/// folder exactly like that, as the tree gives it.
pub(crate) fn check_name(folder: &OwnedFd, name: &str) -> Result<(), Refusal> {
    if name.is_ascii() && !name.contains('~') {
        return Ok(());
    }

    let mut entries = Dir::read_from(folder).map_err(refusal_of)?.take(ENTRIES_MOST + OWN_NAMES);
    let is_listed = entries.any(|found| found.is_ok_and(|entry| entry.file_name().to_bytes() == name.as_bytes()));

    if is_listed { Ok(()) } else { Err(Refusal::Missing) }
}

/// The bytes as they are given: a picture by how it begins, else a text.
fn given(bytes: Vec<u8>) -> Result<FileRead, Refusal> {
    let length = bytes.len() as u64;
    let picture = media_of(&bytes);

    if length > if picture.is_some() { PICTURE_BYTES_MOST } else { TEXT_BYTES_MOST } {
        return Err(Refusal::TooLarge);
    }

    let version = Sha256::digest(&bytes).iter().map(|byte| format!("{byte:02x}")).collect();

    if let Some(media) = picture {
        if !can_be_shown(&bytes).ok_or(Refusal::Binary)? {
            return Err(Refusal::TooLarge);
        }

        return Ok(FileRead::Picture { version, media, content: STANDARD.encode(&bytes) });
    }

    match String::from_utf8(bytes) {
        Ok(text) if is_private_text(&text) => Err(Refusal::Private),
        Ok(text) if !text.contains('\0') => Ok(FileRead::Text { version, text }),
        _ => Err(Refusal::Binary),
    }
}

/// What is shown of something; none for a pipe, a socket or a device.
fn shown_type(found: FileType) -> Option<EntryType> {
    match found {
        FileType::Directory => Some(EntryType::Folder),
        FileType::RegularFile => Some(EntryType::File),
        FileType::Symlink => Some(EntryType::Link),
        _ => None,
    }
}

fn refusal_of(refused: Errno) -> Refusal {
    match refused {
        Errno::LOOP => Refusal::Link,
        Errno::NOENT | Errno::NOTDIR | Errno::ISDIR | Errno::NXIO => Refusal::Missing,
        _ => Refusal::Unreadable,
    }
}
