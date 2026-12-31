//! The script of a line and the program together: what a person answers on the screens of the script is what the program takes.

#![allow(clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

mod common;

use std::io::{Cursor, Write as _};
use std::process::{Command, Stdio};

use common::{MEETING, Recorded, Signer, place, text};
use journal_machine::meeting::{Line, Window, meet};
use journal_machine::{Answers, BadAnswer, Folder};
use wire::Digest;

/// The script, without the line that runs it.
const SCRIPT: &str = include_str!("../../../domain/Machines/resources/terminal/run-processes.sh");

/// What the person says to the three questions of yes or no.
struct Said {
    personal: &'static str,
    all_tests: &'static str,
    login: &'static str,
}

/// The script with each mark that is left, such as `@PIN@`, as a plain word.
fn filled(script: &str) -> String {
    let mut done = String::new();
    let mut rest = script;

    while let Some((before, after)) = rest.split_once('@') {
        let is_mark =
            |name: &str| !name.is_empty() && name.bytes().all(|byte| byte.is_ascii_uppercase() || byte == b'_');

        done.push_str(before);

        if let Some((_, tail)) = after.split_once('@').filter(|(name, _)| is_mark(name)) {
            done.push('x');
            rest = tail;
        } else {
            done.push('@');
            rest = after;
        }
    }

    done + rest
}

/// The script with its marks filled in by words a screen of the test can tell apart, and screens that answer by
/// themselves.
fn harness(said: &Said) -> String {
    let mut script = SCRIPT.replace("\nmain \"$@\"", "").replace("@LIBRARY@", "").replace("@SCREENS@", "");

    for (mark, word) in [("@ASK_LOGIN@", "'login'"), ("@ASK_ATTENDED@", "'personal'"), ("@ASK_BY_ITSELF@", "'all'")] {
        script = script.replace(mark, word);
    }

    let script = filled(&script);

    let Said { personal, all_tests, login } = said;

    format!(
        r#"{script}
run_screen_alone() {{ printf '{{"name":"tower","places":"5","memory":"8 GB","disk":"40 GB"}}' > "$2.typed"; }}
ask_choice() {{
    case "$1" in
        personal) answer={personal} ;;
        all) answer={all_tests} ;;
        *) answer={login} ;;
    esac
}}
chosen_answer() {{
    case "$answer" in
        y) printf 'yes' ;;
        *) printf 'no' ;;
    esac
}}
# The programs are built where no jq is, and the script only reads words of one flat record here.
jq() {{
    [ "$1" = -r ] || {{ printf '{{}}\n'; return 0; }}
    for key in $(printf '%s' "$2" | tr ',' ' '); do
        case "$key" in
            .*) sed -n "s/.*\"${{key#.}}\":\"\([^\"]*\)\".*/\1/p" "$3"; echo ;;
        esac
    done
}}
start_progress() {{ :; }}
set_value() {{ :; }}
show_beside() {{ cat "$TMPDIR/said" > /dev/null; wait "$(cat "$TMPDIR/meeting")"; }}
screens=$TMPDIR machine_root=$TMPDIR/root machine_name=tower values=$TMPDIR/values
ask_meeting
meet_journal
"#
    )
}

/// Runs the script up to the program, and gives the arguments and the input the program was started with.
fn started_with(said: &Said) -> (Vec<String>, String) {
    let folder = place();
    std::fs::create_dir_all(folder.join("offline")).unwrap();
    std::fs::write(folder.join("offline/machine-choice.json"), "{}").unwrap();
    std::fs::write(folder.join("offline/machine-setup.json"), "{}").unwrap();
    std::fs::write(folder.join("address"), "https://journal.example").unwrap();
    std::fs::write(
        folder.join("program"),
        "#!/bin/sh\nprintf '%s\\n' \"$@\" > \"$HOME/args\"\ncat > \"$HOME/input\"\n",
    )
    .unwrap();

    let run = Command::new("sh")
        .args(["-c", &harness(said)])
        .env("HOME", &folder)
        .env("TMPDIR", &folder)
        .env_remove("XDG_CONFIG_HOME")
        .output()
        .unwrap();

    assert!(run.status.success(), "{}", String::from_utf8_lossy(&run.stderr));

    let read = |name: &str| std::fs::read_to_string(folder.join(name)).unwrap();

    (read("args").lines().map(str::to_owned).collect(), read("input"))
}

fn line_of(signer: &Signer) -> Line {
    let arguments: Vec<String> = [
        ["--address", "wss://new.example/connect"],
        ["--journal-key", Digest::of(b"journal").as_str()],
        ["--order-key", &signer.public()],
        ["--meeting", MEETING],
    ]
    .concat()
    .into_iter()
    .map(str::to_owned)
    .collect();

    Line::of(&arguments, "4k2m-9xq7".to_owned()).unwrap()
}

/// Has the program meet with what the script gave it, and gives whether it takes the machine as personal, runs all
/// tests and starts at login.
fn taken(said: &Said) -> (bool, bool, bool) {
    let (arguments, input) = started_with(said);
    assert_eq!((arguments[0].as_str(), input.as_str()), ("meet", ""));
    let (_, answers) = Answers::take(&arguments[1..]).unwrap();
    let mut window = Window::new(Cursor::new(Vec::new()), Vec::new());
    window.answer_with(answers.unwrap());
    let folder = Folder::open(place()).unwrap();
    let met = meet(&mut window, folder, line_of(&Signer::new()), &Recorded::default(), 7).unwrap().unwrap();
    let allowed = met.keeper.allowed();

    (allowed.attended, allowed.by_itself, met.starts_at_login)
}

#[test]
fn no_start_at_login_leaves_the_machine_personal() {
    assert_eq!(taken(&Said { personal: "y", all_tests: "n", login: "n" }), (true, false, false));
}

#[test]
fn a_start_at_login_reaches_the_program_as_that() {
    assert_eq!(taken(&Said { personal: "y", all_tests: "n", login: "y" }), (true, false, true));
}

fn arguments(answers: &[&str]) -> Vec<String> {
    answers.iter().flat_map(|answer| ["--answer".to_owned(), (*answer).to_owned()]).collect()
}

const ALL: [&str; 7] =
    ["name=tower", "places=2", "memory=4 GB", "disk=20 GB", "attended=yes", "by_itself=no", "login=no"];

#[test]
fn a_name_the_program_does_not_ask_by_is_refused() {
    let mut given = ALL.to_vec();
    given.push("colour=red");

    assert_eq!(Answers::take(&arguments(&given)), Err(BadAnswer::Unknown("colour".to_owned())));
}

#[test]
fn a_question_without_its_answer_is_named() {
    assert_eq!(Answers::take(&arguments(&ALL[..6])), Err(BadAnswer::Missing("login")));
}

#[test]
fn an_answer_the_question_cannot_take_is_refused() {
    let mut given = ALL.to_vec();
    given[4] = "attended=maybe";

    assert_eq!(Answers::take(&arguments(&given)), Err(BadAnswer::Invalid("attended".to_owned())));
}

#[test]
fn an_older_script_that_types_its_answers_is_told_to_get_a_new_command() {
    let home = place();
    let signer = Signer::new();
    let journal = Digest::of(b"journal");
    let mut program = Command::new(env!("CARGO_BIN_EXE_journal-machine"))
        .args(["meet", "--address", "wss://new.example/connect", "--journal-key", journal.as_str()])
        .args(["--order-key", &signer.public(), "--meeting", MEETING])
        .env("HOME", &home)
        .env("JOURNAL_MACHINE_CODE", "4k2m-9xq7")
        .env_remove("XDG_CONFIG_HOME")
        .stdin(Stdio::piped())
        .stdout(Stdio::piped())
        .spawn()
        .unwrap();
    program.stdin.take().unwrap().write_all(b"tower\n2\n4 GB\n20 GB\nn\n").unwrap();

    let output = program.wait_with_output().unwrap();

    assert!(!output.status.success());
    assert!(String::from_utf8_lossy(&output.stdout).contains(&text("command_old", &[])));
}
