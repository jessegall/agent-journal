//! Where a name of a PHP file is declared and used, over a whole project.

use std::fs;
use std::path::PathBuf;

use std::time::Duration;

use files::{Answer, PARSE_ARGUMENT, ParserProgram, Project, SoughtUsages, Usages, answer};

struct Folder(PathBuf);

impl Folder {
    fn new(name: &str, files: &[(&str, &str)]) -> Self {
        let folder = std::env::temp_dir().join(format!("usages-{name}-{}", std::process::id()));
        let _ = fs::remove_dir_all(&folder);

        for (path, text) in files {
            let file = folder.join(path);

            assert!(file.parent().is_some_and(|parent| fs::create_dir_all(parent).is_ok()));
            assert!(fs::write(file, text).is_ok());
        }

        Self(folder)
    }

    fn open(&self) -> Project {
        let program = env!("CARGO_BIN_EXE_journal-files");

        self.parsing_with(program, &[PARSE_ARGUMENT], Duration::from_secs(5))
    }

    fn parsing_with(&self, program: &str, arguments: &[&str], wait: Duration) -> Project {
        let Ok(project) = Project::open(&self.0, Vec::new()) else { unreachable!() };
        let arguments = arguments.iter().map(|&argument| argument.to_owned()).collect();

        project.parsing_with(ParserProgram { program: program.into(), arguments, wait })
    }
}

impl Drop for Folder {
    fn drop(&mut self) {
        let _ = fs::remove_dir_all(&self.0);
    }
}

fn sought(path: &str, line: usize, column: usize) -> SoughtUsages {
    SoughtUsages { version: 1, path: path.to_owned(), line, column, choice: 0, cursor: None }
}

/// The answer once the list of files is whole.
fn usages(project: &Project, sought: &SoughtUsages) -> Usages {
    loop {
        let Ok(found) = project.usages(sought) else { unreachable!() };

        if !found.is_reading {
            return found;
        }
    }
}

const INVOICE: &str = "<?php\nnamespace Billing;\n\nfinal class Invoice\n{\n    public function send(): void {}\n}\n";
const ORDER: &str = "<?php\nnamespace Sales;\n\nuse Billing\\Invoice;\n\n$made = new Invoice();\n$made->send();\n";
const LEGACY: &str = "<?php\n$invoice = new Invoice(1);\n$invoice->other->send();\n";
const OTHER: &str = "<?php\nnamespace Stock;\n\nfinal class Invoice {}\nnew Invoice();\n";

fn project(name: &str) -> Folder {
    Folder::new(
        name,
        &[("src/Invoice.php", INVOICE), ("src/Order.php", ORDER), ("legacy.php", LEGACY), ("src/Stock.php", OTHER)],
    )
}

fn places(found: &Usages) -> Vec<(&str, usize, &str, Option<&str>)> {
    found.rows.iter().map(|row| (row.path.as_str(), row.line, row.role, row.doubt)).collect()
}

#[test]
fn a_class_is_found_where_it_is_declared_and_used_and_nowhere_a_namesake_stands() {
    let folder = project("class");
    let found = usages(&folder.open(), &sought("src/Order.php", 6, 13));

    assert_eq!(found.subjects, ["Billing\\Invoice"]);
    assert_eq!(
        places(&found),
        [
            ("src/Invoice.php", 4, "definition", None),
            ("src/Order.php", 4, "import", None),
            ("src/Order.php", 6, "new", None),
            ("legacy.php", 2, "new", Some("no_namespace")),
        ],
    );
    assert_eq!(found.next, None);
    assert_eq!(found.total, 4);
}

#[test]
fn a_method_takes_in_the_calls_nothing_can_tell_apart_as_possible() {
    let folder = project("method");
    let found = usages(&folder.open(), &sought("src/Invoice.php", 6, 22));

    assert_eq!(found.subjects, ["Billing\\Invoice::send"]);
    assert_eq!(
        places(&found),
        [
            ("src/Invoice.php", 6, "definition", None),
            ("src/Order.php", 7, "call", None),
            ("legacy.php", 3, "call", Some("unknown_receiver")),
        ],
    );
}

#[test]
fn a_place_without_a_name_has_no_subject_and_a_newer_question_is_not_able() {
    let folder = project("nothing");
    let found = usages(&folder.open(), &sought("src/Order.php", 2, 1));

    assert!(found.subjects.is_empty() && found.rows.is_empty());

    let question = br#"{"ask":"usages","version":99,"path":"src/Order.php","line":6,"column":13}"#;

    assert!(matches!(answer(&folder.open(), question), Answer::Refused(files::Refusal::NotAble)));
}

#[test]
fn a_lookup_starts_one_program_and_parses_only_the_files_that_hold_the_name() {
    let folder = project("count");
    let extra = folder.0.join("src/Money.php");

    assert!(fs::write(extra, "<?php\nnamespace Billing;\n\nfinal class Money {}\n").is_ok());

    let project = folder.open();
    let sought = sought("src/Order.php", 6, 13);
    let _ = usages(&project, &sought);
    let before = project.parsed_so_far();
    let _ = usages(&project, &sought);
    let after = project.parsed_so_far();

    // The file of the name, then the four of the five that hold it.
    assert_eq!((after.0 - before.0, after.1 - before.1), (1, 5));
}

#[test]
fn a_project_with_two_nested_worktrees_reads_each_own_file_once_per_search_slice() {
    let folder = Folder::new(
        "worktrees",
        &[
            ("open/Invoice.php", INVOICE),
            ("z-source/Order.php", ORDER),
            ("a/tests/Order.php", ORDER),
            ("submodule/.git", "gitdir: ../.git/modules/submodule\n"),
            ("submodule/Order.php", ORDER),
            ("copies/one/.git", "gitdir: ../../.git/worktrees/one\n"),
            ("copies/one/open/Invoice.php", INVOICE),
            ("copies/one/z-source/Order.php", ORDER),
            ("copies/two/.git", "gitdir: /repo/.git/worktrees/two\n"),
            ("copies/two/open/Invoice.php", INVOICE),
            ("copies/two/z-source/Order.php", ORDER),
        ],
    );
    let project = folder.open();
    let found = usages(&project, &sought("open/Invoice.php", 4, 14));

    assert_eq!((found.searched, found.total), (4, 4));
    // One read locates the subject, then four reads search the project. The old walk searched eight files.
    assert_eq!(project.files_opened(), 5);
    assert_eq!(project.entries_looked_at(), 12);
    assert_eq!(
        places(&found),
        [
            ("open/Invoice.php", 4, "definition", None),
            ("submodule/Order.php", 4, "import", None),
            ("submodule/Order.php", 6, "new", None),
            ("z-source/Order.php", 4, "import", None),
            ("z-source/Order.php", 6, "new", None),
            ("a/tests/Order.php", 4, "import", None),
            ("a/tests/Order.php", 6, "new", None),
        ],
    );

    assert_eq!(project.usages(&sought("copies/one/open/Invoice.php", 4, 14)), Err(files::Refusal::Missing));
    assert_eq!(project.files_opened(), 5);
}

#[test]
fn a_parser_that_ends_or_hangs_fails_its_lookup_alone() {
    let folder = project("crash");
    let wait = Duration::from_millis(100);

    for script in ["head -c 4 >/dev/null; exit 139", "exec sleep 30"] {
        let project = folder.parsing_with("/bin/sh", &["-c", script], wait);
        let question = br#"{"ask":"usages","version":1,"path":"src/Order.php","line":6,"column":13}"#;

        assert!(matches!(answer(&project, question), Answer::Refused(files::Refusal::Unreadable)), "{script}");
        assert!(project.read("src/Order.php").is_ok());
    }
}

#[test]
fn a_typescript_name_is_found_in_scripts_and_never_in_php() {
    let folder = Folder::new(
        "script",
        &[
            ("src/invoice.ts", "export class Invoice {}\n"),
            ("src/order.ts", "import { Invoice } from './invoice';\nnew Invoice();\n"),
            ("src/Invoice.php", INVOICE),
        ],
    );
    let found = usages(&folder.open(), &sought("src/order.ts", 2, 5));

    assert_eq!(found.subjects, ["Invoice · src/invoice"]);
    assert_eq!(
        places(&found),
        [
            ("src/invoice.ts", 1, "definition", None),
            ("src/order.ts", 1, "import", None),
            ("src/order.ts", 2, "new", None)
        ],
    );
    assert_eq!(found.total, 2);
}

#[test]
fn a_rust_name_is_found_from_the_crate_path_that_names_it() {
    let folder = Folder::new(
        "rust",
        &[
            ("src/billing.rs", "pub struct Invoice;\n"),
            ("src/print.rs", "use crate::billing::Invoice;\nfn show(bill: Invoice) {}\n"),
        ],
    );
    let found = usages(&folder.open(), &sought("src/billing.rs", 1, 12));

    assert_eq!(found.subjects, ["Invoice · src/billing"]);
    assert_eq!(
        places(&found),
        [
            ("src/billing.rs", 1, "definition", None),
            ("src/print.rs", 1, "import", None),
            ("src/print.rs", 2, "type", None)
        ],
    );
}
