//! What a project gives of its folders and files, and what it never gives.

#![allow(clippy::unwrap_used, clippy::panic)]

use std::fs;
use std::os::unix::fs::symlink;
use std::path::PathBuf;
use std::sync::atomic::{AtomicU32, Ordering};

use files::{Answer, ENTRIES_MOST, EntryType, FileRead, Project, Refusal, TEXT_BYTES_MOST, answer};

static NUMBER: AtomicU32 = AtomicU32::new(0);

/// A folder with a project in it and a secret beside it, gone once this is dropped.
struct World(PathBuf);

impl World {
    fn new() -> Self {
        let name = format!("files-{}-{}", std::process::id(), NUMBER.fetch_add(1, Ordering::Relaxed));
        let world = Self(std::env::temp_dir().canonicalize().unwrap().join(name));

        fs::create_dir_all(world.0.join("project/web/src")).unwrap();
        fs::write(world.0.join("secret.txt"), "outside").unwrap();
        world.write("web/src/refund.ts", "const a = 1;\n");

        world
    }

    fn write(&self, path: &str, content: impl AsRef<[u8]>) {
        let file = self.0.join("project").join(path);

        fs::create_dir_all(file.parent().unwrap()).unwrap();
        fs::write(file, content).unwrap();
    }

    fn link(&self, target: &str, path: &str) {
        symlink(target, self.0.join("project").join(path)).unwrap();
    }

    fn project(&self) -> Project {
        Project::open(&self.0.join("project"), vec!["CLAUDE.local.md".to_owned()]).unwrap()
    }

    fn names(&self, path: &str) -> Vec<String> {
        self.project().list(path).unwrap().entries.into_iter().map(|entry| entry.name).collect()
    }
}

impl Drop for World {
    fn drop(&mut self) {
        fs::remove_dir_all(&self.0).ok();
    }
}

#[test]
fn a_folder_gives_its_own_entries_with_the_folders_first() {
    let world = World::new();

    world.write("README.md", "");
    world.write("app/deep/below.php", "");
    world.write(".git/config", "");

    assert_eq!(world.names(""), ["app", "web", "README.md"]);
    assert_eq!(world.names("web/src"), ["refund.ts"]);
}

#[test]
fn a_file_gives_its_text_with_its_version() {
    let world = World::new();
    let FileRead::Text { version, text } = world.project().read("web/src/refund.ts").unwrap() else { panic!() };

    assert_eq!(text, "const a = 1;\n");
    assert_eq!(version.len(), 64);
}

#[test]
fn no_path_leads_out_of_the_project() {
    let world = World::new();
    let outside = world.0.join("secret.txt").display().to_string();
    let paths =
        ["../secret.txt", "web/../../secret.txt", "web/..", "./web", "web//src", "web/", "a\0b", "..\\secret.txt"];

    for path in paths.into_iter().chain([outside.as_str()]) {
        assert_eq!(world.project().read(path), Err(Refusal::Malformed), "{path}");
        assert_eq!(world.project().list(path), Err(Refusal::Malformed), "{path}");
    }
}

#[test]
fn no_link_is_followed_wherever_it_stands_or_leads() {
    let world = World::new();

    world.write(".env", "KEY=1");
    world.link("../secret.txt", "out.txt");
    world.link("..", "up");
    world.link(".env", "settings.txt");
    world.link("web", "inside");

    for path in ["out.txt", "up/secret.txt", "settings.txt", "inside/src/refund.ts"] {
        assert_eq!(world.project().read(path), Err(Refusal::Link), "{path}");
    }

    for path in ["up", "inside", "inside/src"] {
        assert_eq!(world.project().list(path), Err(Refusal::Link), "{path}");
    }

    let listed = world.project().list("").unwrap().entries;
    let links: Vec<_> =
        listed.iter().filter(|entry| entry.r#type == EntryType::Link).map(|entry| &entry.name).collect();

    assert_eq!(links, ["inside", "out.txt", "settings.txt", "up"]);
}

#[test]
fn a_project_that_is_a_link_itself_does_not_open() {
    let world = World::new();

    symlink("project", world.0.join("other")).unwrap();

    assert!(Project::open(&world.0.join("other"), Vec::new()).is_err());
}

#[test]
fn a_private_file_shows_by_name_and_never_opens() {
    let world = World::new();
    let private = [
        ".env",
        ".ENV.local",
        "web/.env.production",
        "certificates/server.pem",
        "deploy/id_ed25519",
        ".docker/config.json",
        ".journal/rules/key.md",
        ".npmrc",
        "backup.dump",
        "CLAUDE.local.md",
        ".git/config",
        "infra/production.tfvars",
        "infra/terraform.tfstate",
        "app/release.keystore",
        "app/upload.jks",
        "config/credentials.json",
        ".claude/settings.local.json",
        "web/.dev.vars",
        "vault.kdbx",
    ];

    for path in private {
        world.write(path, "secret");

        assert_eq!(world.project().read(path), Err(Refusal::Private), "{path}");
    }

    assert_eq!(world.project().list(".journal"), Err(Refusal::Private));

    let listed = world.project().list("").unwrap().entries;
    let shown = listed.iter().filter(|entry| entry.is_private).map(|entry| entry.name.as_str()).collect::<Vec<_>>();

    assert_eq!(shown, [".journal", ".env", ".ENV.local", ".npmrc", "backup.dump", "CLAUDE.local.md", "vault.kdbx"]);
}

#[test]
fn an_older_folder_of_the_journal_is_as_private_as_its_own() {
    let world = World::new();

    world.write(".journal.bak.2/key", "secret");

    assert_eq!(world.project().read(".journal.bak.2/key"), Err(Refusal::Private));
    assert_eq!(world.project().list(".journal.bak.2"), Err(Refusal::Private));
}

#[test]
fn a_dump_opens_without_its_rows_alone() {
    let world = World::new();
    let start = "--\n-- PostgreSQL database dump\n--\n\nCREATE TABLE users (id int);\n";
    let rows = [
        format!("{start}COPY public.users (id) FROM stdin;\n1\n\\.\n"),
        "-- MySQL dump 10.13\n\nINSERT INTO `users` VALUES (1);\n".to_owned(),
        "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\nINSERT INTO users VALUES(1);\n".to_owned(),
    ];

    for (number, dump) in rows.iter().enumerate() {
        let path = format!("backup-{number}.sql");

        world.write(&path, dump);

        assert_eq!(world.project().read(&path), Err(Refusal::Private), "{path}");
    }

    for (path, code) in [("schema.sql", start), ("seed.sql", "-- the first users\nINSERT INTO users VALUES (1);\n")] {
        world.write(path, code);

        assert!(world.project().read(path).is_ok(), "{path}");
    }
}

#[test]
fn a_private_key_never_opens_under_another_name_and_code_about_keys_does() {
    let world = World::new();
    let begins = |sort: &str| format!("-----BEGIN {sort}PRIVATE KEY-----");
    let signs = "MIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIB";
    let keys = [
        format!("notes\n{}\nProc-Type: 4,ENCRYPTED\n", begins("RSA ")),
        format!("{}\n{signs}\n", begins("OPENSSH ")),
        format!("{{\"private_key\": \"{}\\n{signs}\\n\"}}", begins("")),
        "-----BEGIN PGP PRIVATE KEY BLOCK-----\n".to_owned(),
    ];

    for key in keys {
        world.write("notes.txt", &key);

        assert_eq!(world.project().read("notes.txt"), Err(Refusal::Private), "{key}");
    }

    for code in
        [format!("if text.contains(\"{}\") {{}}", begins("")), format!("-----BEGIN CERTIFICATE-----\n{signs}\n")]
    {
        world.write("notes.txt", &code);

        assert!(world.project().read("notes.txt").is_ok(), "{code}");
    }
}

#[test]
fn ordinary_code_with_such_a_name_opens() {
    let world = World::new();

    for path in
        [".env.example", ".docker/app/Dockerfile", "database/schema.sql", "app/[id]/page.tsx", "src/cookies/read.ts"]
    {
        world.write(path, "code");

        assert!(world.project().read(path).is_ok(), "{path}");
    }
}

#[test]
fn a_text_has_a_limit_and_other_bytes_are_no_text() {
    let world = World::new();
    let most = usize::try_from(TEXT_BYTES_MOST).unwrap();

    world.write("most.txt", "a".repeat(most));
    world.write("more.txt", "a".repeat(most + 1));
    world.write("program", b"\x7fELF\0\0");
    world.write("dot.png", png(4, 4));
    world.write("composer.lock", "a".repeat(400_000));

    assert!(world.project().read("composer.lock").is_ok(), "a file of the size of a lock file opens");
    assert!(world.project().read("most.txt").is_ok());
    assert_eq!(world.project().read("more.txt"), Err(Refusal::TooLarge));
    assert_eq!(world.project().read("program"), Err(Refusal::Binary));
    assert!(matches!(world.project().read("dot.png"), Ok(FileRead::Picture { media: "image/png", .. })));
}

/// The first bytes of a PNG of this size.
fn png(width: u32, height: u32) -> Vec<u8> {
    [b"\x89PNG\r\n\x1a\n\0\0\0\rIHDR".as_slice(), &width.to_be_bytes(), &height.to_be_bytes()].concat()
}

#[test]
fn a_picture_opens_only_when_it_says_a_size_a_page_can_hold() {
    let world = World::new();
    let jpeg = |height: u8, width: u8| {
        let start = [0xff, 0xd8, 0xff, 0xe0, 0, 4, 1, 1, 0xff, 0xc0, 0, 17, 8];

        [start.as_slice(), &[height, 0, width, 0]].concat()
    };
    let pictures = [
        (png(5_000, 10_000), None),
        (png(5_001, 10_000), Some(Refusal::TooLarge)),
        (png(u32::MAX, u32::MAX), Some(Refusal::TooLarge)),
        (b"GIF89a\x04\0\x04\0".to_vec(), None),
        (b"GIF89a\xff\xff\xff\xff".to_vec(), Some(Refusal::TooLarge)),
        (jpeg(1, 1), None),
        (jpeg(200, 200), Some(Refusal::TooLarge)),
        (b"\x89PNG\r\n\x1a\nrest".to_vec(), Some(Refusal::Binary)),
        (b"\xff\xd8\xff".to_vec(), Some(Refusal::Binary)),
    ];

    for (number, (bytes, refusal)) in pictures.into_iter().enumerate() {
        world.write("dot", bytes);

        assert_eq!(world.project().read("dot").err(), refusal, "{number}");
    }
}

#[test]
fn what_is_gone_or_something_else_is_missing() {
    let world = World::new();

    assert_eq!(world.project().read("gone.ts"), Err(Refusal::Missing));
    assert_eq!(world.project().read("web"), Err(Refusal::Missing));
    assert_eq!(world.project().read(""), Err(Refusal::Missing));
    assert_eq!(world.project().list("gone"), Err(Refusal::Missing));
    assert_eq!(world.project().list("web/src/refund.ts"), Err(Refusal::Missing));
}

#[test]
fn a_name_a_disk_may_read_as_another_one_opens_only_as_it_is_listed() {
    let world = World::new();

    world.write("web~1/caf\u{e9}.md", "words");

    assert!(matches!(world.project().read("web~1/caf\u{e9}.md"), Ok(FileRead::Text { .. })));

    // The same letter written with a sign of its own, a sign nobody sees, and the short name of a longer one.
    for path in ["web~1/cafe\u{301}.md", "web/src/refund\u{200c}.ts", "WEB~1/caf\u{e9}.md", "web/src/REFUND~1.TS"] {
        assert_eq!(world.project().read(path), Err(Refusal::Missing), "{path}");
    }

    assert_eq!(world.project().list("we\u{200c}b"), Err(Refusal::Missing));
}

#[test]
fn a_folder_with_too_much_is_cut_and_says_so() {
    let world = World::new();

    for number in 0..=ENTRIES_MOST {
        world.write(&format!("many/{number}.txt"), "");
    }

    let listed = world.project().list("many").unwrap();

    assert_eq!(listed.entries.len(), ENTRIES_MOST);
    assert!(listed.is_cut);
}

#[test]
fn what_is_not_shown_counts_for_the_limit_too() {
    let world = World::new();

    world.write("many/.keep", "");

    for number in 0..ENTRIES_MOST {
        let _socket = std::os::unix::net::UnixListener::bind(world.0.join(format!("project/many/{number}"))).unwrap();
    }

    let listed = world.project().list("many").unwrap();

    assert!(listed.is_cut);
    assert!(listed.entries.len() <= 1);
}

#[test]
fn only_the_two_questions_are_answered() {
    let world = World::new();
    let project = world.project();
    let asked = |question: &str| serde_json::to_value(answer(&project, question.as_bytes())).unwrap();

    let folder = asked(r#"{"ask":"folder","path":"web"}"#);
    let file = asked(r#"{"ask":"file","path":"web/src/refund.ts"}"#);

    assert_eq!(folder.pointer("/folder/entries/0/name"), Some(&"src".into()));
    assert_eq!(file.pointer("/file/text"), Some(&"const a = 1;\n".into()));

    for question in [r#"{"ask":"run","path":"web"}"#, r#"{"ask":"file","path":"web","as":"root"}"#, "", "[]"] {
        assert_eq!(answer(&project, question.as_bytes()), Answer::Refused(Refusal::Malformed), "{question}");
    }

    let long = format!(r#"{{"ask":"file","path":"{}"}}"#, "a".repeat(9_000));

    assert_eq!(answer(&project, long.as_bytes()), Answer::Refused(Refusal::Malformed));
}
