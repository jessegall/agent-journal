//! Files found by their name: what is listed, how it is ranked, what it costs and what never counts.

#![allow(clippy::unwrap_used, clippy::panic)]

use std::fs;
use std::os::unix::fs::{PermissionsExt as _, symlink};
use std::path::PathBuf;
use std::sync::atomic::{AtomicU32, Ordering};

use files::{Answer, Found, NAMES_ROWS_MOST, Project, Refusal, Sought, answer};

static NUMBER: AtomicU32 = AtomicU32::new(0);

/// A folder with a project in it, gone once this is dropped.
struct World(PathBuf);

impl World {
    fn new() -> Self {
        let name = format!("names-{}-{}", std::process::id(), NUMBER.fetch_add(1, Ordering::Relaxed));
        let world = Self(std::env::temp_dir().canonicalize().unwrap().join(name));

        fs::create_dir_all(world.0.join("project")).unwrap();

        world
    }

    fn holding(paths: &[&str]) -> Self {
        let world = Self::new();

        for path in paths {
            world.write(path);
        }

        world
    }

    fn path(&self, path: &str) -> PathBuf {
        self.0.join("project").join(path)
    }

    fn write(&self, path: &str) {
        let file = self.path(path);

        fs::create_dir_all(file.parent().unwrap()).unwrap();
        fs::write(file, "words").unwrap();
    }

    fn project(&self) -> Project {
        Project::open(&self.0.join("project"), vec!["CLAUDE.local.md".to_owned()]).unwrap()
    }
}

impl Drop for World {
    fn drop(&mut self) {
        fs::remove_dir_all(&self.0).ok();
    }
}

fn sought(query: &str) -> Sought {
    Sought {
        version: 1,
        query: query.to_owned(),
        folder: String::new(),
        near: String::new(),
        recent: Vec::new(),
        cursor: None,
        with_built: false,
        again: false,
    }
}

/// The answer once the list is whole.
fn found(project: &Project, asked: &Sought) -> Found {
    loop {
        let found = project.names(asked).unwrap();

        if !found.is_reading {
            return found;
        }
    }
}

fn paths(project: &Project, query: &str) -> Vec<String> {
    found(project, &sought(query)).files.into_iter().map(|file| file.path).collect()
}

/// 20,000 files in 200 folders, one of which is the one looked for.
fn big() -> World {
    let world = World::new();

    for folder in 0..200 {
        let folder = world.path(&format!("domain/part{folder:03}"));

        fs::create_dir_all(&folder).unwrap();

        for file in 0..100 {
            fs::write(folder.join(format!("Thing{file:03}.php")), "").unwrap();
        }
    }

    world.write("domain/Code/src/Jobs/ReadProjectFiles.php");

    world
}

#[test]
fn a_large_tree_is_looked_at_once_and_no_file_is_opened() {
    let world = big();
    let project = world.project();
    let first = project.names(&sought("rdprfi")).unwrap();

    assert!(first.is_reading);
    assert!(first.next.is_none());

    let found = found(&project, &sought("rdprfi"));
    let entries = 20_000 + 200 + 1 + 4;

    assert_eq!(found.files.first().unwrap().path, "domain/Code/src/Jobs/ReadProjectFiles.php");
    assert_eq!(found.listed, 20_001);
    assert_eq!(project.entries_looked_at(), entries);

    for _ in 0..3 {
        project.names(&sought("thing")).unwrap();
    }

    assert_eq!(project.entries_looked_at(), entries);
    assert_eq!(project.files_opened(), 0);
}

#[test]
fn a_file_that_cannot_be_opened_is_found_all_the_same() {
    let world = World::holding(&["closed.txt"]);

    fs::set_permissions(world.path("closed.txt"), fs::Permissions::from_mode(0o000)).unwrap();

    assert_eq!(paths(&world.project(), "closed"), ["closed.txt"]);
}

#[test]
fn the_rows_are_ranked_by_how_the_name_answers() {
    let world = World::holding(&[
        "a/rpf",
        "a/rpfile.ts",
        "a/ReadProjectFiles.php",
        "a/xrpf.ts",
        "a/r_x_p_x_f.ts",
        "rpf/other.ts",
    ]);

    assert_eq!(
        paths(&world.project(), "rpf"),
        ["a/rpf", "a/rpfile.ts", "a/ReadProjectFiles.php", "a/xrpf.ts", "a/r_x_p_x_f.ts", "rpf/other.ts"]
    );
}

#[test]
fn initials_find_words_however_they_are_joined_and_missing_letters_do_not() {
    let world = World::holding(&["read_project_files.rs", "ReadProjectFiles.php"]);
    let project = world.project();

    assert_eq!(paths(&project, "RPF"), ["ReadProjectFiles.php", "read_project_files.rs"]);
    assert_eq!(paths(&project, "rdprfi"), ["ReadProjectFiles.php", "read_project_files.rs"]);
    assert!(paths(&project, "rpfz").is_empty());
    assert!(paths(&project, "fpr").is_empty());
}

#[test]
fn folders_and_more_words_narrow_it_down() {
    let world = World::holding(&["Code/Jobs/readproject.php", "Chat/Jobs/readproject.php", "Invoice/service.php"]);
    let project = world.project();

    assert_eq!(paths(&project, "Code/Jobs/readpr"), ["Code/Jobs/readproject.php"]);
    assert_eq!(paths(&project, "Invoice service"), ["Invoice/service.php"]);

    for outside in ["/etc/passwd", "../", "Jobs/Code/readpr"] {
        assert!(paths(&project, outside).is_empty(), "{outside}");
    }
}

#[test]
fn the_folder_a_person_is_in_and_the_last_visits_break_a_tie() {
    let world = World::holding(&["a/note.md", "b/note.md", "c/note.md"]);
    let project = world.project();
    let mut asked = Sought { recent: vec!["c/note.md".to_owned()], ..sought("note") };
    let rows = |asked: &Sought| found(&project, asked).files.into_iter().map(|file| file.path).collect::<Vec<_>>();

    assert_eq!(rows(&asked), ["c/note.md", "a/note.md", "b/note.md"]);

    asked.near = "b".to_owned();

    assert_eq!(rows(&asked), ["b/note.md", "c/note.md", "a/note.md"]);

    asked.folder = "a".to_owned();

    assert_eq!(rows(&asked), ["a/note.md"]);
}

#[test]
fn the_typed_letters_are_marked_as_a_browser_counts() {
    let world = World::holding(&["\u{1f600}/ab.txt"]);
    let found = found(&world.project(), &sought("ab"));

    assert_eq!(found.files.first().unwrap().marks, [3, 4]);
}

#[test]
fn private_names_links_and_built_folders_never_count() {
    let world = World::holding(&[
        "key.txt",
        ".env",
        "server.key",
        ".ssh/key.txt",
        ".git/key.txt",
        "CLAUDE.local.md",
        "vendor/key.txt",
        "node_modules/key.txt",
    ]);

    symlink("key.txt", world.path("key.link")).unwrap();
    symlink(".ssh", world.path("keys")).unwrap();

    let project = world.project();
    let open = found(&project, &sought("key"));

    assert_eq!(open.listed, 1);
    assert_eq!(open.files.first().unwrap().path, "key.txt");

    let with_built = found(&project, &Sought { with_built: true, ..sought("key") });

    assert_eq!(with_built.listed, 3);
    assert_eq!(project.names(&Sought { folder: ".ssh".to_owned(), ..sought("key") }), Err(Refusal::Private));
    assert_eq!(project.names(&Sought { folder: "..".to_owned(), ..sought("key") }), Err(Refusal::Malformed));
}

#[test]
fn nested_checkouts_are_always_out_and_git_ignores_follow_the_built_switch() {
    let world = World::holding(&[
        "root/item.txt",
        "root/ignored/item.txt",
        "nested/ignored/item.txt",
        "nested/out-6/item.txt",
        "nested/deep/out-7/item.txt",
        "deep/cache/item.txt",
        "deep/cache/keep/item.txt",
        "deep/cache/keep/extra/item.txt",
        "item space.txt",
        "#item.txt",
        "!item.txt",
        "local/item.txt",
        "trash/item.txt",
        "trash/reopened/item.txt",
        "copies/one/item.txt",
        "copies/two/item.txt",
        "nested-repo/.git/HEAD",
        "nested-repo/item.txt",
        "modules/sub/item.txt",
    ]);

    fs::write(world.path("copies/one/.git"), "gitdir: ../../.git/worktrees/one\n").unwrap();
    fs::write(world.path("copies/two/.git"), "gitdir: /other/project/.git/worktrees/two\n").unwrap();
    fs::write(world.path("modules/sub/.git"), "gitdir: ../../.git/modules/sub\n").unwrap();
    fs::create_dir_all(world.path(".git/info")).unwrap();
    fs::write(world.path(".git/info/exclude"), "local/\nroot/\n").unwrap();
    fs::write(
        world.path(".gitignore"),
        "!root/\n/root/ignored/\ndeep/**/cache/**\n!deep/cache/keep/\n!deep/cache/keep/item.txt\n\
         trash/\n!trash/reopened/item.txt\nitem\\ space.txt\n\\#item.txt\n\\!item.txt\n",
    )
    .unwrap();
    fs::write(world.path("nested/.gitignore"), "/ignored/\n/out-[[:digit:]]/\n").unwrap();

    let project = world.project();
    let plain = paths(&project, "item");

    assert_eq!(plain.len(), 4);
    for path in ["root/item.txt", "nested/deep/out-7/item.txt", "deep/cache/keep/item.txt", "modules/sub/item.txt"] {
        assert!(plain.iter().any(|found| found == path), "{path}");
    }

    let with_built = found(&project, &Sought { with_built: true, ..sought("item") });

    assert_eq!(with_built.files.len(), 15);
    assert!(
        with_built.files.iter().all(|file| !file.path.starts_with("copies/") && !file.path.starts_with("nested-repo/"))
    );
    assert_eq!(project.files_opened(), 0);

    world.write("copies/one/new.txt");
    world.write("local/new.txt");
    world.write("root/new.txt");
    project.changed(&["copies/one/new.txt".to_owned(), "local/new.txt".to_owned(), "root/new.txt".to_owned()]);

    assert_eq!(paths(&project, "new"), ["root/new.txt"]);

    fs::write(world.path(".gitignore"), "").unwrap();
    project.changed(&[".gitignore".to_owned()]);

    assert!(paths(&project, "item").iter().any(|path| path == "trash/item.txt"));
    assert!(!paths(&project, "item").iter().any(|path| path.starts_with("copies/")));

    let copy = Project::open(&world.path("copies/one"), Vec::new()).unwrap();

    assert_eq!(paths(&copy, "item"), ["item.txt"]);
}

#[test]
fn more_rows_come_after_the_cursor_until_the_list_changes() {
    let world = World::new();

    for number in 0..120 {
        world.write(&format!("row{number:03}.txt"));
    }

    let project = world.project();
    let first = found(&project, &sought("row"));
    let next = Sought { cursor: first.next.clone(), ..sought("row") };
    let second = found(&project, &next);

    assert_eq!(first.files.len(), NAMES_ROWS_MOST);
    assert_eq!(second.files.first().unwrap().path, "row050.txt");
    assert_eq!((first.more, second.more), (70, 20));
    assert!(!second.is_restarted);

    world.write("row999.txt");
    project.changed(&["row999.txt".to_owned()]);

    let after = found(&project, &next);

    assert!(after.is_restarted);
    assert_eq!(after.files.first().unwrap().path, "row000.txt");
}

#[test]
fn an_answer_stays_small_however_long_the_paths_are() {
    let world = World::new();
    let folder = vec!["a".repeat(200); 6].join("/");

    for number in 0..60 {
        world.write(&format!("{folder}/long{number}"));
    }

    let project = world.project();
    let found = found(&project, &sought("long"));

    assert!(found.files.len() < NAMES_ROWS_MOST);
    assert!(found.next.is_some());
    assert!(serde_json::to_vec(&found).unwrap().len() <= 65_536);
}

#[test]
fn a_change_brings_one_entry_up_to_the_disk() {
    let world = World::holding(&["src/old.ts", "src/kept.ts", "src/deep/below.ts"]);
    let project = world.project();
    let changed = |path: &str| project.changed(&[path.to_owned()]);

    assert_eq!(found(&project, &sought("ts")).listed, 3);

    let looked = project.entries_looked_at();

    world.write("src/new.ts");
    changed("src/new.ts");
    fs::rename(world.path("src/old.ts"), world.path("src/renamed.ts")).unwrap();
    changed("src/old.ts");
    changed("src/renamed.ts");

    assert_eq!(paths(&project, "new"), ["src/new.ts"]);
    assert_eq!(paths(&project, "renamed"), ["src/renamed.ts"]);
    assert!(paths(&project, "old").is_empty());

    fs::rename(world.path("src/deep"), world.path("src/other")).unwrap();
    changed("src/deep");
    changed("src/other");

    assert_eq!(paths(&project, "below"), ["src/other/below.ts"]);

    world.write(".env");
    changed(".env");
    changed("src/RENAMED.ts");

    assert_eq!(found(&project, &sought("ts")).listed, 4);
    assert_eq!(project.entries_looked_at(), looked + 1);
    assert_eq!(project.files_opened(), 0);
}

#[test]
fn a_file_that_went_without_a_word_is_not_given() {
    let world = World::holding(&["gone.txt", "stays.txt"]);
    let project = world.project();

    assert_eq!(found(&project, &sought("txt")).listed, 2);

    fs::remove_file(world.path("gone.txt")).unwrap();

    assert_eq!(paths(&project, "txt"), ["stays.txt"]);
    assert_eq!(found(&project, &sought("txt")).listed, 1);
}

#[test]
fn a_new_list_is_made_when_it_is_asked_for() {
    let world = World::holding(&["a.txt"]);
    let project = world.project();

    assert_eq!(paths(&project, "txt"), ["a.txt"]);

    world.write("b.txt");

    assert_eq!(paths(&project, "txt"), ["a.txt"]);
    assert_eq!(found(&project, &Sought { again: true, ..sought("txt") }).listed, 2);
}

#[test]
fn the_question_over_the_wire_is_versioned_and_bounded() {
    let world = World::holding(&["a.txt"]);
    let project = world.project();
    let said = |question: String| serde_json::to_string(&answer(&project, question.as_bytes())).unwrap();

    assert!(said(r#"{"ask":"names","version":1,"query":"a"}"#.to_owned()).contains(r#""path":"a.txt""#));
    assert_eq!(said(r#"{"ask":"changed","paths":["a.txt"]}"#.to_owned()), r#""noted""#);
    assert_eq!(said(r#"{"ask":"names","version":2,"query":"a"}"#.to_owned()), r#"{"refused":"not_able"}"#);

    let long = format!(r#"{{"ask":"names","version":1,"query":"{}"}}"#, "a".repeat(257));

    assert_eq!(said(long), r#"{"refused":"too_large"}"#);
    assert_eq!(
        answer(&project, br#"{"ask":"names","version":1,"query":"a","run":1}"#),
        Answer::Refused(Refusal::Malformed)
    );
}

#[test]
fn changes_that_went_unnoticed_have_the_list_made_anew() {
    let world = World::holding(&["a.txt"]);
    let project = world.project();

    assert_eq!(found(&project, &sought("txt")).listed, 1);

    world.write("b.txt");

    assert_eq!(answer(&project, br#"{"ask":"changed","paths":[],"is_lost":true}"#), Answer::Noted);
    assert_eq!(found(&project, &sought("txt")).listed, 2);
}
