//! The names of the files a project allows, listed once and kept while the program runs. No file is opened for it.

use std::collections::{BTreeSet, VecDeque};

/// The most files and folders that are looked at for one list.
pub const NAMES_ENTRIES_MOST: usize = 50_000;

/// The most bytes of the paths of one list.
pub const NAMES_BYTES_MOST: usize = 8 * 1024 * 1024;

/// How deep folders are listed.
pub const NAMES_DEPTH_MOST: usize = 64;

/// How many entries one question looks at before it answers with what it has. The next question goes on.
pub const NAMES_SLICE: usize = 5_000;

/// The folders of dependencies and of what is built, which are left out unless they are asked for.
const BUILT: [&str; 5] = ["build", "dist", "node_modules", "target", "vendor"];

/// The files of a project as far as they are listed.
#[derive(Debug)]
pub(crate) struct Names {
    pub(crate) files: BTreeSet<Box<str>>,
    /// The folders that are not listed yet, the nearest first.
    pub(crate) waiting: VecDeque<String>,
    /// The entries the list stands for, which its limit is about.
    pub(crate) held: usize,
    /// Every entry that was ever looked at for it.
    pub(crate) looked: usize,
    bytes: usize,
    /// Whether a limit left something out.
    pub(crate) is_cut: bool,
    /// Another one after each change, so a cursor of an earlier list is known.
    pub(crate) generation: u64,
    with_built: bool,
}

impl Names {
    pub(crate) fn new(with_built: bool) -> Self {
        Self {
            files: BTreeSet::new(),
            waiting: VecDeque::from([String::new()]),
            held: 0,
            looked: 0,
            bytes: 0,
            is_cut: false,
            generation: 0,
            with_built,
        }
    }

    /// Whether a folder of this name is left out of this list.
    pub(crate) fn leaves_out(&self, name: &str) -> bool {
        !self.with_built && BUILT.contains(&name)
    }

    /// Puts a file in the list, unless the list is full.
    pub(crate) fn add(&mut self, path: String) {
        if self.bytes + path.len() > NAMES_BYTES_MOST {
            self.is_cut = true;
        } else {
            let length = path.len();

            if self.files.insert(path.into_boxed_str()) {
                self.bytes += length;
                self.generation += 1;
            }
        }
    }

    /// Takes a file out of the list.
    pub(crate) fn remove(&mut self, path: &str) {
        if self.files.remove(path) {
            self.bytes -= path.len();
            self.generation += 1;
        }
    }

    /// Takes everything below a folder out of the list.
    pub(crate) fn remove_below(&mut self, folder: &str) {
        let start = format!("{folder}/").into_boxed_str();
        let below: Vec<Box<str>> =
            self.files.range(start.clone()..).take_while(|path| path.starts_with(&*start)).cloned().collect();

        for path in below {
            self.remove(&path);
        }
    }
}
