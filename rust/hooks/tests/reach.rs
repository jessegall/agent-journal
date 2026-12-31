//! What a tool reaches outside the folder of its agent is what PHP finds
//! (Domain\Core\Agents\Tests\ShellLines\FolderReachPathsTest).

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

use std::collections::BTreeMap;
use std::fs;

use hooks::private::{BEGINNINGS, KEY_ENDINGS, NAMES, PATHS as PRIVATE_PATHS, SIGN_IN_FOLDERS, SIGN_IN_HOLDERS};
use hooks::reach::Reach;
use hooks::tool::ToolUse;
use serde_json::{Value, json};
use shell::{Dialect, LearnedShapes, Outcome, Rules, ShellLine};

const COMMANDS: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Engine/Fixtures/ShellCorpus/cases.jsonl");
const PATHS: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Fixtures/ToolCards/paths.json");
const RULES: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../resources/shell/classification-rules.json");
const PRIVATE_NAMES: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Fixtures/ToolCards/private-names.json");
const PATCH_HEADERS: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Fixtures/ToolCards/patch-headers.json");
const FOLDER: &str = "/Users/ada/copies/builder/project";

/// Where the agent of the kept paths may go.
fn reach(reads_outside: bool) -> Reach {
    let caches = [".cache", ".npm", ".composer", ".config", ".local/share/journal/tmp", ".tool"];
    let shared =
        ["/tmp", "/private/tmp", "/var/folders", "/private/var/folders", "/usr", "/bin", "/opt/homebrew", "/dev"];
    let open = shared.map(str::to_owned).into_iter().chain(caches.map(|cache| format!("/Users/ada/{cache}")));

    serde_json::from_value(json!({
        "folder": FOLDER,
        "startFolder": FOLDER,
        "copiesFolder": "copies",
        "home": "/Users/ada",
        "openFolders": open.collect::<Vec<_>>(),
        "namedFolders": ["/Users/ada/shared"],
        "readsOutside": reads_outside,
        "outputFolders": ["output"],
        "driverFolders": [".tool"],
    }))
    .unwrap()
}

/// The paths outside in the line.
fn paths_in(rules: &Rules, source: &str) -> Vec<String> {
    let line = ShellLine::read(source, Dialect::Bash);
    let does = LearnedShapes::default().complete(&line, rules.classify(&line));
    let only_reads = line.outcome != Outcome::Complete || does.is_read_only();
    let outside = reach(false).outside_of_line(&line, FOLDER, only_reads);

    assert!(outside.outputs.is_empty(), "{source}");

    outside.named
}

#[test]
fn every_line_reaches_what_php_finds() {
    let rules = Rules::from_json(&fs::read_to_string(RULES).unwrap()).unwrap();
    let kept: BTreeMap<String, BTreeMap<String, Vec<String>>> =
        serde_json::from_str(&fs::read_to_string(PATHS).unwrap()).unwrap();
    let commands = fs::read_to_string(COMMANDS).unwrap();
    let sources = commands.lines().map(|case| serde_json::from_str::<Value>(case).unwrap());
    let sources: BTreeMap<_, _> = sources
        .map(|case| (case["id"].as_str().unwrap().to_owned(), case["source"].as_str().unwrap().to_owned()))
        .collect();

    let written = kept["written"].iter();
    let of_commands = kept["kept"].iter().map(|(id, paths)| (&sources[id], paths));
    let differences: Vec<_> = written
        .chain(of_commands)
        .filter_map(|(line, paths)| {
            let found = paths_in(&rules, line);

            (found != *paths).then(|| format!("{line}\n  PHP {paths:?}\n  here {found:?}"))
        })
        .collect();

    assert!(differences.is_empty(), "{} differ:\n{}", differences.len(), differences.join("\n"));
}

#[test]
fn a_container_command_reaches_only_what_it_names_of_the_machine() {
    let other = "/Users/ada/other";
    let cases = [
        (format!("docker run --rm --volume {FOLDER}/Caddyfile:/etc/caddy/Caddyfile:ro caddy"), vec![]),
        (format!("docker run -v {other}:/etc/caddy/Caddyfile:ro caddy"), vec![other]),
        (format!("docker run --volume={other}:/var/lib/data caddy"), vec![other]),
        (format!("docker run --mount type=bind,source={FOLDER},target=/etc/app caddy"), vec![]),
        (format!("docker run --mount type=bind,src={other},target=/etc/app caddy"), vec![other]),
        (format!("docker run --workdir /var/www --mount=type=bind,source={FOLDER},target=/opt/app caddy"), vec![]),
        ("docker compose run -v ./data:/var/lib/data -w /usr/src web".to_owned(), vec![]),
        (format!("docker compose run -v {other}:/var/lib/data web"), vec![other]),
        ("docker exec --workdir /etc/caddy web ls".to_owned(), vec![]),
        (format!("docker cp web:/etc/caddy/Caddyfile {FOLDER}/Caddyfile"), vec![]),
        (
            "docker compose cp web:/var/log/app.log /Users/ada/other/app.log".to_owned(),
            vec!["/Users/ada/other/app.log"],
        ),
        (format!("sudo docker run -v {FOLDER}:/opt/app caddy"), vec![]),
        ("docker run -v /:/var/host caddy".to_owned(), vec!["/"]),
    ];

    for (line, paths) in cases {
        let read = ShellLine::read(&line, Dialect::Bash);

        assert_eq!(reach(false).outside_of_line(&read, FOLDER, false).named, paths, "{line}");
    }
}

/// The paths for which the tool is refused, used where the agent works.
fn refused(reads_outside: bool, sort: &str, input: Value) -> Vec<String> {
    let tool: ToolUse =
        serde_json::from_value(json!({ "name": "Tool", "type": sort, "folder": FOLDER, "input": input })).unwrap();
    let reach = reach(reads_outside);
    let outside = reach.outside_of(&tool, false).unwrap();

    if reach.refuses(&outside) { outside.named } else { Vec::new() }
}

#[test]
fn what_stands_after_a_group_of_commands_reaches_its_files_too() {
    let rules = Rules::from_json(&fs::read_to_string(RULES).unwrap()).unwrap();

    assert_eq!(paths_in(&rules, "{ echo x; } > /Users/other/file"), ["/Users/other/file"]);
    assert_eq!(paths_in(&rules, "(true) > \"$(rm /Users/other/file)\""), ["/Users/other/file"]);
    assert_eq!(paths_in(&rules, "OUT=/Users/other/file; { echo x; } >> $OUT"), ["/Users/other/file"]);
    assert!(paths_in(&rules, "{ echo x; } > notes.txt").is_empty());
}

#[test]
fn a_tool_that_reads_or_changes_files_reaches_the_files_it_names() {
    let inside = format!("{FOLDER}/app/a.php");

    assert!(refused(false, "read", json!({ "file_path": inside })).is_empty());
    assert!(refused(false, "read", json!({ "pattern": "**/*.vue", "path": "app" })).is_empty());
    assert!(refused(false, "read", json!({ "file_path": "/Users/ada/shared/a.md" })).is_empty());
    assert!(
        refused(false, "write", json!({ "file_path": inside, "old_string": "/etc", "new_string": "../.." })).is_empty()
    );
    assert!(refused(false, "write", json!({ "command": "*** Update File: app/a.php\n+*** ~/a" })).is_empty());

    assert_eq!(refused(false, "read", json!({ "file_path": "/Users/ada/a.md" })), ["/Users/ada/a.md"]);
    assert_eq!(refused(false, "read", json!({ "path": "~/plans", "pattern": "a" })), ["~/plans"]);
    assert_eq!(refused(false, "write", json!({ "file_path": "/Users/ada/shared/a.md" })), ["/Users/ada/shared/a.md"]);
    assert_eq!(refused(false, "write", json!({ "file_path": "app/../../a.md" })), ["app/../../a.md"]);
    assert_eq!(
        refused(false, "write", json!({ "command": "*** Update File: a.md\n*** Move to: /Users/ada/a.md" })),
        ["/Users/ada/a.md"],
    );
}

#[test]
fn a_loop_that_changes_a_file_outside_does_not_count_as_reading() {
    let line = "for f in a; do rm -rf /Users/ada/other; done";

    assert_eq!(refused(true, "shell", json!({ "command": line })), ["/Users/ada/other"]);
}

#[test]
fn a_process_is_read_from_the_folder_it_runs_in() {
    let started_from = |command: &str| {
        let folder = format!("{FOLDER}/app/Models");
        let tool: ToolUse = serde_json::from_value(
            json!({ "name": "Start", "type": "journal", "folder": folder, "input": { "command": command } }),
        )
        .unwrap();

        reach(false).outside_of(&tool, false).unwrap().named
    };

    assert!(started_from("npm test").is_empty());
    assert_eq!(started_from("cat ../notes.md"), ["../notes.md"]);
    assert_eq!(started_from("go test /Users/ada/other"), ["/Users/ada/other"]);
}

#[test]
fn an_agent_that_may_read_outside_reads_all_but_what_is_private() {
    assert!(refused(true, "read", json!({ "file_path": "/Users/ada/a.md" })).is_empty());
    assert_eq!(refused(true, "read", json!({ "file_path": "/Users/ada/.ssh/config" })), ["/Users/ada/.ssh/config"]);
    assert_eq!(refused(true, "read", json!({ "file_path": "~/.tool/login.json" })), Vec::<String>::new());
    assert_eq!(refused(true, "write", json!({ "file_path": "/Users/ada/a.md" })), ["/Users/ada/a.md"]);
}

#[test]
fn an_agent_that_stands_elsewhere_keeps_its_own_folder() {
    let named_from = |folder: &str, path: &str| {
        let tool: ToolUse = serde_json::from_value(
            json!({ "name": "Edit", "type": "write", "folder": folder, "input": { "path": path } }),
        )
        .unwrap();

        reach(false).outside_of(&tool, false).unwrap().named
    };
    let copy = "/Users/ada/copies/other/project";

    assert!(named_from(&format!("{FOLDER}/domain"), &format!("{FOLDER}/app/User.php")).is_empty());
    assert_eq!(named_from(copy, "a.php"), ["a.php", copy]);
    assert_eq!(named_from("/Users/ada", "a.md"), ["a.md", "/Users/ada"]);
}

/// Whether a shell line run in the folder of the agent is refused.
fn is_refused(source: &str, only_reads: bool) -> bool {
    let reach = reach(true);
    let line = ShellLine::read(source, Dialect::Bash);

    reach.refuses(&reach.outside_of_line(&line, FOLDER, only_reads))
}

#[test]
fn a_private_file_stays_closed_however_it_is_reached() {
    let refused = [
        "cd ~ && cat .ssh/config",
        "cd ~/other && cat .env",
        "cd ~ && head -c 100 Library/Keychains/login.keychain-db",
        "pushd ~ && cat .ssh/config",
        "git -C ~ diff --no-index /dev/null .ssh/config",
        "cat ~/other/{.env,x}.local",
        "cat ~/{.ssh/config,a.md}",
        "cat {~/.ssh/config,a.md}",
        "cat ~/other/dump.sql",
        "zcat ~/backups/a.sql.gz",
        "cat ~/.zsh_history",
        "cat ~/.cargo/credentials.toml",
        "cat ~/.config/gh/hosts.yml",
        "cat ~/.claude/.credentials.json",
        "cat ~/.codex/auth.json",
        "cd ~/.config && cat gh/hosts.yml",
        "cat ~/.config/journal/machine/token",
        "cat /users/ada/.ssh/config",
        "cat /./Users/ada/.ssh/config",
        "cat ~ada/.ssh/config",
    ];

    for source in refused {
        assert!(is_refused(source, true), "{source}");
    }

    assert!(is_refused("touch ~ada/x", false));
    assert!(is_refused("touch /./Users/ada/x", false));
}

#[test]
fn a_whole_folder_outside_is_not_searched() {
    let refused = [
        "grep -r PRIVATE ~",
        "grep -rn KEY ~/other",
        "rg --hidden KEY ~",
        "rg KEY ~ -g .env",
        "find ~ -name id_rsa -exec cat {} +",
        "find ~ -name '*.txt' | xargs cat",
        "diff -r ~ /tmp/empty",
        "cd ~ && grep -r KEY projects",
        "grep -r token ~/.config",
    ];

    for source in refused {
        assert!(is_refused(source, true), "{source}");
    }
}

#[test]
fn ordinary_reading_stays_open() {
    let allowed = [
        "cat ~/other/README.md",
        "cd ~/other && cat README.md",
        "cd ~/other && git log --oneline -5",
        "ls ~/other",
        "rg KEY ~/other",
        "grep -n foo ~/other/src/a.php",
        "grep -rn foo .",
        "grep -rn foo src 2>/dev/null",
        "rg --hidden foo .",
        "find . -name '*.rs' -exec grep -n x {} +",
        "diff -r src tests",
        "cat .env",
        "cat config/{app,auth}.php",
        "cat auth.json",
        "git -C app log",
        "cd app && grep -r foo ..",
        "grep -r foo ~/.cache/x",
    ];

    for source in allowed {
        assert!(!is_refused(source, true), "{source}");
    }
}

#[test]
fn a_tool_that_stands_outside_reads_and_changes_nothing_there() {
    let reach = reach(true);
    let refused = |command: &str, only_reads: bool| {
        let tool: ToolUse = serde_json::from_value(
            json!({ "name": "Bash", "type": "shell", "folder": "/Users/ada", "input": { "command": command } }),
        )
        .unwrap();

        reach.refuses(&reach.outside_of(&tool, only_reads).unwrap())
    };

    assert!(refused("rm -r other", false));
    assert!(refused("touch notes.md", false));
    assert!(refused("cat .ssh/config", true));
    assert!(!refused("cat README.md", true));
}

#[test]
fn a_search_tool_goes_through_no_folder_outside() {
    let reach = reach(true);
    let refused = |path: &str| {
        let tool: ToolUse = serde_json::from_value(json!({
            "name": "Grep", "type": "read", "folder": FOLDER,
            "input": { "path": path, "pattern": "KEY", "glob": ".env" },
        }))
        .unwrap();

        reach.refuses(&reach.outside_of(&tool, true).unwrap())
    };

    assert!(refused("/Users/ada"));
    assert!(refused("/Users/ada/other"));
    assert!(!refused("/Users/ada/other/README.md"));
    assert!(!refused(FOLDER));
    assert!(!refused("app"));
}

#[test]
fn the_saved_output_of_a_run_is_told_apart() {
    let path = "/Users/ada/app/.journal/localhost/chats/01mas77avnvekewp2ap3tvqpt7/output/1.log";
    let tool: ToolUse = serde_json::from_value(
        json!({ "name": "Read", "type": "read", "folder": FOLDER, "input": { "file_path": path } }),
    )
    .unwrap();
    let outside = reach(false).outside_of(&tool, true).unwrap();

    assert_eq!(outside.outputs, [(path.to_owned(), "01mas77avnvekewp2ap3tvqpt7".to_owned())]);
    assert!(outside.named.is_empty());
}

#[test]
fn the_skills_of_a_session_are_told_apart_and_only_for_reading() {
    let session = "/Users/ada/app/.journal/localhost/session-folders/01mas77avnvekewp2ap3tvqpt7";
    let outside = |name: &str, kind: &str, path: &str, only_reads: bool| {
        let tool: ToolUse = serde_json::from_value(
            json!({ "name": name, "type": kind, "folder": FOLDER, "input": { "file_path": path } }),
        )
        .unwrap();

        reach(false).outside_of(&tool, only_reads).unwrap()
    };
    let skill = format!("{session}/skills/inertia/SKILL.md");

    assert_eq!(
        outside("Read", "read", &skill, true).outputs,
        [(skill.clone(), "01mas77avnvekewp2ap3tvqpt7".to_owned())]
    );
    assert_eq!(outside("Write", "write", &skill, false).named, std::slice::from_ref(&skill));

    for beside in ["CLAUDE.md", "skills-other/SKILL.md", "skills/../CLAUDE.md", "skills/inertia/.env"] {
        let path = format!("{session}/{beside}");

        assert!(outside("Read", "read", &path, true).outputs.is_empty(), "{beside}");
    }
}

/// PHP holds its lists against the same file (Domain\Core\Agents\Tests\Support\PrivatePathRuleTest).
#[test]
fn the_private_names_are_those_of_php() {
    let kept: BTreeMap<String, Vec<String>> =
        serde_json::from_str(&fs::read_to_string(PRIVATE_NAMES).unwrap()).unwrap();
    let here: [(&str, &[&str]); 6] = [
        ("names", &NAMES),
        ("beginnings", &BEGINNINGS),
        ("endings", &KEY_ENDINGS),
        ("paths", &PRIVATE_PATHS),
        ("signInHolders", &SIGN_IN_HOLDERS),
        ("signInFolders", &SIGN_IN_FOLDERS),
    ];

    for (list, names) in here {
        assert_eq!(kept[list], names, "{list}");
    }
}

#[test]
fn a_patch_header_with_spaces_before_it_names_its_file() {
    let cases: Vec<Value> = serde_json::from_str(&fs::read_to_string(PATCH_HEADERS).unwrap()).unwrap();

    for case in cases {
        let input = json!({ "command": case["patch"] });
        let tool = json!({ "name": "apply_patch", "type": "write", "folder": FOLDER, "input": input });
        let tool: ToolUse = serde_json::from_value(tool).unwrap();
        let mut named = reach(false).outside_of(&tool, false).unwrap().named;
        let mut expected: Vec<String> = serde_json::from_value(case["files"].clone()).unwrap();

        named.sort();
        expected.sort();

        assert_eq!(named, expected, "{}", case["patch"]);
    }
}

/// What the tool reaches for an agent that may not read outside its folder.
fn reached(name: &str, sort: &str, input: Value) -> (hooks::reach::Outside, bool) {
    let tool: ToolUse =
        serde_json::from_value(json!({ "name": name, "type": sort, "folder": FOLDER, "input": input })).unwrap();
    let reach = reach(false);
    let outside = reach.outside_of(&tool, false).unwrap();
    let is_refused = reach.refuses(&outside);

    (outside, is_refused)
}

#[test]
fn a_line_with_very_many_paths_names_only_some() {
    let line = format!("for a in b; do echo x:{}; done", "~/a:".repeat(15_000));
    let (outside, is_refused) = reached("Bash", "shell", json!({ "command": line }));

    assert!(is_refused);
    assert!(outside.named.len() <= 32);
    assert!(outside.named.iter().map(String::len).sum::<usize>() < 1_000);

    let unbroken = format!("for a in b; do echo x:{}; done", "~/a=".repeat(15_000));
    let (outside, is_refused) = reached("Bash", "shell", json!({ "command": unbroken }));

    assert!(is_refused);
    assert_eq!(outside.unchecked, Some(hooks::reach::Unchecked::TooMuch));

    let apart: String = (0..100).map(|place| format!(" /etc/{place}")).collect();
    let (outside, is_refused) = reached("Bash", "shell", json!({ "command": format!("cat{apart}") }));

    assert!(is_refused);
    assert_eq!(outside.named.len(), 32);
}

#[test]
fn a_line_that_works_out_to_too_much_is_refused() {
    let doubled = format!("a=xxxxxxxx; {}cat $a", "a=$a$a; ".repeat(40));
    let (outside, is_refused) = reached("Bash", "shell", json!({ "command": doubled }));

    assert!(is_refused);
    assert_eq!(outside.unchecked, Some(hooks::reach::Unchecked::TooMuch));
}

#[test]
fn a_patch_of_very_many_files_is_refused() {
    let patch = |count: usize| {
        let files: String = (0..count).map(|place| format!("*** Add File: src/{place}\n")).collect();

        reached("apply_patch", "write", json!({ "command": files }))
    };

    assert!(!patch(1_000).1);
    assert!(patch(1_001).1);
}

#[test]
fn a_colon_ends_a_path_and_a_step_up_behind_it_still_counts() {
    let line = "for a in b; do echo ~/copies/builder/project/x:/../../../../.ssh/id_rsa; done";
    let (_, is_refused) = reached("Bash", "shell", json!({ "command": line }));

    assert!(is_refused);

    let inside = "for f in src/*.ts; do cat \"$f\"; done";

    assert!(!reached("Bash", "shell", json!({ "command": inside })).1);
    assert!(!reached("Bash", "shell", json!({ "command": "cd src && ls" })).1);
}

#[test]
fn a_line_that_cannot_be_read_is_refused_for_an_agent_that_stays_in_its_folder() {
    let many = format!("{}cat ~/.ssh/id_rsa", ":;".repeat(1_025));
    let deep = format!("{}cat ~/.ssh/id_rsa{}", "( ".repeat(33), " )".repeat(33));
    let long = format!("cat ~/.ssh/id_rsa # {}", "a".repeat(70_000));

    for line in [many, deep, long, "cat ~/.ssh/id_rsa; ls *(N)".to_owned()] {
        let (outside, is_refused) = reached("Bash", "shell", json!({ "command": line }));

        assert!(is_refused);
        assert_eq!(outside.unchecked, Some(hooks::reach::Unchecked::Unread));
    }

    for line in ["git add . && git commit -m \"a: b\"", "cd src && ls", "for f in src/*.ts; do cat \"$f\"; done"] {
        assert!(!reached("Bash", "shell", json!({ "command": line })).1, "{line}");
    }
}

#[test]
fn another_spelling_of_a_private_file_is_as_private() {
    let spelled = "/Users/ada/.\u{17f}\u{17f}h/id_r\u{17f}a";

    for path in ["/Users/ada/.ssh/id_rsa", "/Users/ada/.SSH/ID_RSA", spelled, "/Users/ada/.\u{df}h/config"] {
        let tool: ToolUse = serde_json::from_value(
            json!({ "name": "Read", "type": "read", "folder": FOLDER, "input": { "file_path": path } }),
        )
        .unwrap();
        let reach = reach(true);

        assert!(reach.refuses(&reach.outside_of(&tool, true).unwrap()), "{path}");
    }

    let line = format!("cat {spelled}");
    let tool: ToolUse = serde_json::from_value(
        json!({ "name": "Bash", "type": "shell", "folder": FOLDER, "input": { "command": line } }),
    )
    .unwrap();
    let reading = reach(true);

    assert!(reading.refuses(&reading.outside_of(&tool, true).unwrap()));
}

#[test]
fn another_spelling_of_a_path_outside_is_outside() {
    for line in [
        "rm -rf /Volumes/Backup/a",
        "rm -rf /VOLUMES/Backup/a",
        "rm -rf /bin/../Volumes/Backup/a",
        "rm -rf /mnt/c/Users/ada/a",
        "rm -rf /srv/a",
        "rm -rf /root/a",
        "rm -rf /media/a",
        "rm -rf /data/a",
        "for a in b; do cat /users/ADA/.\u{17f}\u{17f}h/config; done",
    ] {
        assert!(reached("Bash", "shell", json!({ "command": line })).1, "{line}");
    }

    for line in ["git add . && git commit -m \"a: b\"", "cd src && ls", "grep -rn /hooks/journal src"] {
        assert!(!reached("Bash", "shell", json!({ "command": line })).1, "{line}");
    }
}
