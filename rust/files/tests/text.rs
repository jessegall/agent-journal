//! Lines found by their text: how a search reads in slices, what it skips and what it never opens.

#![allow(clippy::unwrap_used)]

use std::fs;
use std::path::PathBuf;
use std::sync::atomic::{AtomicU32, Ordering};

use files::{FILES_SLICE, Matched, Project, SoughtText, TEXT_ROWS_MOST};

static NUMBER: AtomicU32 = AtomicU32::new(0);

struct World(PathBuf);

impl World {
    fn new() -> Self {
        let name = format!("text-{}-{}", std::process::id(), NUMBER.fetch_add(1, Ordering::Relaxed));
        let world = Self(std::env::temp_dir().canonicalize().unwrap().join(name));

        fs::create_dir_all(&world.0).unwrap();

        world
    }

    fn write(&self, path: &str, content: impl AsRef<[u8]>) {
        let file = self.0.join(path);

        fs::create_dir_all(file.parent().unwrap()).unwrap();
        fs::write(file, content).unwrap();
    }

    fn project(&self) -> Project {
        Project::open(&self.0, Vec::new()).unwrap()
    }
}

impl Drop for World {
    fn drop(&mut self) {
        fs::remove_dir_all(&self.0).ok();
    }
}

fn sought(query: &str) -> SoughtText {
    SoughtText {
        version: 1,
        query: query.to_owned(),
        folder: String::new(),
        match_case: false,
        whole_words: false,
        cursor: None,
        with_built: false,
        ending: String::new(),
    }
}

fn lines(found: &Matched) -> Vec<(&str, usize)> {
    found.matches.iter().map(|matched| (matched.path.as_str(), matched.line)).collect()
}

#[test]
fn a_text_is_found_by_its_letters_case_and_words() {
    let world = World::new();

    world.write("a.php", "  event('invoice.sent');\nInvoice.Sent\ninvoiceXsent\nmy_invoice.sent\n");

    let project = world.project();
    let found = project.text(&sought("invoice.sent")).unwrap();

    assert_eq!(lines(&found), [("a.php", 1), ("a.php", 2), ("a.php", 4)]);
    assert_eq!(found.matches.first().unwrap().text, "event('invoice.sent');");
    assert_eq!(found.matches.first().unwrap().marks, [7, 19]);

    let exact = SoughtText { match_case: true, whole_words: true, ..sought("invoice.sent") };

    assert_eq!(lines(&project.text(&exact).unwrap()), [("a.php", 1)]);
}

#[test]
fn what_is_too_large_or_no_text_is_counted_and_what_is_private_is_not() {
    let world = World::new();

    world.write("big.txt", "x".repeat(2_000_001));
    world.write("binary.dat", b"word\0word");
    world.write(".env", "word");
    world.write("notes.txt", "-----BEGIN PRIVATE KEY-----\nword\n");
    world.write("open.txt", "word");

    let project = world.project();
    let found = project.text(&sought("word")).unwrap();

    assert_eq!(lines(&found), [("open.txt", 1)]);
    assert_eq!((found.skipped, found.searched, found.total), (2, 4, 4));
    assert!(found.next.is_none());
}

#[test]
fn a_search_stops_at_its_limits_and_goes_on_from_there() {
    let world = World::new();

    for number in 0..FILES_SLICE + 1 {
        world.write(&format!("f{number:04}"), "nothing");
    }

    world.write("z", "word\n".repeat(TEXT_ROWS_MOST + 2));

    let project = world.project();
    let first = project.text(&sought("word")).unwrap();

    assert!(first.matches.is_empty());
    assert_eq!(project.files_opened(), FILES_SLICE);

    let second = project.text(&SoughtText { cursor: first.next, ..sought("word") }).unwrap();

    assert_eq!(second.matches.len(), TEXT_ROWS_MOST);

    let third = project.text(&SoughtText { cursor: second.next, ..sought("word") }).unwrap();

    assert_eq!(lines(&third), [("z", 51), ("z", 52)]);
    assert!(third.next.is_none());
}

#[test]
fn text_keeps_its_order_across_pages_and_only_includes_ignored_files_when_asked() {
    let world = World::new();

    world.write(".gitignore", "*.log\n");
    world.write("a/tests/match.txt", "word\n");
    world.write("z-source/match.txt", "word\n".repeat(TEXT_ROWS_MOST));
    world.write("ignored.log", "word\n");
    world.write("copies/one/.git", "gitdir: ../../.git/worktrees/one\n");
    world.write("copies/one/match.txt", "word\n");

    let project = world.project();
    let first = project.text(&sought("word")).unwrap();

    assert_eq!(first.matches.len(), TEXT_ROWS_MOST);
    assert!(first.matches.iter().all(|row| row.path == "z-source/match.txt"));

    let next = project.text(&SoughtText { cursor: first.next, ..sought("word") }).unwrap();

    assert_eq!(lines(&next), [("a/tests/match.txt", 1)]);
    assert_eq!(next.next, None);

    let built = project.text(&SoughtText { with_built: true, ..sought("word") }).unwrap();

    assert_eq!(lines(&built).first(), Some(&("ignored.log", 1)));
    assert_eq!(built.total, 4);
}
