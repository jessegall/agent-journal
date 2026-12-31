//! The first meeting at the machine, what is in the folder, the start at login and the program as it runs.

#![allow(clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

mod common;

use std::io::Cursor;
use std::os::unix::fs::PermissionsExt as _;
use std::path::Path;
use std::process::Command;
use std::time::Duration;

use common::{MEETING, NOW, Recorded, Signer, journal, keeper, place, text, whole};
use journal_machine::control::{self, Word};
use journal_machine::meeting::{Ended, Line, Notice, Running, Window, meet, run};
use journal_machine::{
    Allowed, Answer, Call, Calls, DockerAt, Folder, Journal, MachineKey, NoStart, Owner, Places, Sigstore, Transport,
    Unreachable, Unsafe, amount_of, start_at_login, stop_at_login,
};
use tokio::sync::{mpsc, oneshot};
use wire::{Digest, Enroll};

type Typed = Window<Cursor<Vec<u8>>, Vec<u8>>;

fn typed(lines: &str) -> Typed {
    Window::new(Cursor::new(lines.as_bytes().to_vec()), Vec::new())
}

fn said(window: &Typed) -> String {
    String::from_utf8(window.output().clone()).unwrap()
}

fn line_of(journal: &str, signer: &Signer) -> Line {
    let arguments: Vec<String> = [
        ["--address", "wss://new.example/connect"],
        ["--journal-key", Digest::of(journal.as_bytes()).as_str()],
        ["--order-key", &signer.public()],
        ["--meeting", MEETING],
    ]
    .concat()
    .into_iter()
    .map(str::to_owned)
    .collect();

    Line::of(&arguments, "4k2m-9xq7".to_owned()).unwrap()
}

/// A transport that hands out the calls the test sends, once.
struct MadeUp(Option<mpsc::Receiver<Call>>);

struct Handed(mpsc::Receiver<Call>);

impl Calls for Handed {
    async fn next(&mut self) -> Option<Call> {
        self.0.recv().await
    }
}

impl Transport for MadeUp {
    type Calls = Handed;

    async fn open(&mut self) -> Result<Handed, Unreachable> {
        self.0.take().map(Handed).ok_or(Unreachable)
    }
}

async fn ask(journal: &mpsc::Sender<Call>, method: &str, target: &str, body: Vec<u8>) -> Answer {
    let (reply, answered) = oneshot::channel();

    journal.send(Call { method: method.to_owned(), target: target.to_owned(), body, reply }).await.unwrap();
    answered.await.unwrap()
}

fn running(ends_once_met: bool) -> Running {
    Running {
        control: None,
        asked: None,
        docker: DockerAt(None),
        ends_once_met,
        seals: Sigstore,
        program: "/nowhere".into(),
    }
}

#[test]
fn it_asks_the_name_and_what_is_allowed_and_writes_nothing_before_the_yes() {
    let path = place();
    let folder = Folder::open(path.clone()).unwrap();
    let mut window = typed("Laptop\n2\nmuch\n8 GB\n\n\n\ny\n");
    let met = meet(&mut window, folder, line_of("journal", &Signer::new()), &Recorded::default(), 7).unwrap().unwrap();

    assert!(met.starts_at_login);
    assert_eq!(met.words.len(), 4);
    assert!(said(&window).contains(&text("allowed", &[("places", "2"), ("memory", "8 GB"), ("disk", "20 GB")])));
    assert_eq!(met.docker.0.unwrap().to_str(), Some("/nowhere/docker.sock"));
    assert_eq!(std::fs::read_dir(&path).unwrap().count(), 0);
}

#[test]
fn a_line_of_another_journal_names_the_one_served_and_asks_first() {
    let signer = Signer::new();
    let path = place();
    let folder = Folder::open(path).unwrap();

    folder.serve(&[(Journal::FILE, serde_json::to_vec(&journal(&signer)).unwrap())]).unwrap();

    let mut no = typed("n\n");
    let refused = meet(&mut no, folder.clone(), line_of("other", &signer), &Recorded::default(), 7).unwrap();

    assert!(refused.is_none());
    let question = text("other_journal", &[("host", "journal.example")]);

    assert!(said(&no).contains(&question));

    let mut same = typed("Laptop\n\n\n\n\n\nn\n");
    let met = meet(&mut same, folder.clone(), line_of("journal", &signer), &Recorded::default(), 7).unwrap();

    assert!(met.is_some());
    assert!(!said(&same).contains(&question));

    let kept: Journal = folder.served().read_json(Journal::FILE).unwrap().unwrap();

    assert_eq!(kept.address, "wss://journal.example/connect");
}

#[test]
fn a_line_with_a_missing_or_unknown_argument_is_refused() {
    let arguments = |words: &[&str]| words.iter().map(|word| (*word).to_owned()).collect::<Vec<_>>();

    assert!(Line::of(&arguments(&["--address", "a"]), "code".to_owned()).is_none());
    assert!(Line::of(&arguments(&["--root", "a"]), "code".to_owned()).is_none());
    assert!(Line::of(&arguments(&["--address"]), "code".to_owned()).is_none());
}

#[test]
fn an_amount_is_read_in_its_unit() {
    assert_eq!(amount_of("4 GB"), Some(4 << 30));
    assert_eq!(amount_of("512mb"), Some(512 << 20));
    assert_eq!(amount_of("20"), Some(20 << 30));

    for nothing in ["", "0", "-1 GB", "1.5 GB", "99999999999 TB"] {
        assert_eq!(amount_of(nothing), None, "{nothing}");
    }
}

#[test]
fn a_file_or_folder_another_user_can_read_stops_the_start_and_is_named() {
    let path = place();
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&path, &signer, &key);

    assert_eq!(whole(keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW)).0, 204);

    let folder = Folder::open(path.clone()).unwrap().served();
    let file = path.join("journal/key");

    assert_eq!(MachineKey::read(&folder).unwrap().unwrap().digest(), key.digest());

    std::fs::set_permissions(&file, std::fs::Permissions::from_mode(0o640)).unwrap();
    assert!(matches!(MachineKey::read(&folder), Err(Unsafe::Open(named)) if named == file));

    std::fs::remove_file(&file).unwrap();
    std::os::unix::fs::symlink("/dev/null", &file).unwrap();
    assert!(matches!(MachineKey::read(&folder), Err(Unsafe::Open(_))));

    std::fs::set_permissions(&path, std::fs::Permissions::from_mode(0o750)).unwrap();
    assert!(matches!(Folder::open(path), Err(Unsafe::Open(_))));
}

#[test]
fn the_start_at_login_is_a_service_of_the_user_and_is_taken_away_again() {
    for is_mac in [true, false] {
        let home = place();
        let places = Places { home: home.clone(), settings: home.join(".config"), is_mac };
        let system = Recorded::default();

        start_at_login(&system, &places, std::path::Path::new("/home/a & b/journal-machine")).unwrap();

        let service = std::fs::read_to_string(places.service()).unwrap();
        let program = if is_mac { "/home/a &amp; b/journal-machine" } else { "\"/home/a & b/journal-machine\" run" };

        assert!(service.contains(program), "{service}");

        stop_at_login(&system, &places);

        assert!(!places.service().exists());
        assert!(system.asked.lock().unwrap().iter().all(|asked| !asked.contains("sudo")));
    }

    let home = place();
    let places = Places { home: home.clone(), settings: home.join(".config"), is_mac: false };
    let without = Recorded { missing: vec!["systemctl"], ..Recorded::default() };

    assert_eq!(start_at_login(&without, &places, std::path::Path::new("/p")), Err(NoStart::Unsupported));
    assert!(!places.service().exists());
}

#[tokio::test(start_paused = true)]
async fn without_a_yes_the_program_ends_with_the_line() {
    let signer = Signer::new();
    let mut keeper = keeper(&place(), &signer, &MachineKey::make().unwrap());
    let mut notices = Vec::new();
    let started = tokio::time::Instant::now();
    let ended = run(&mut keeper, MadeUp(None), running(true), |notice| notices.push(notice)).await;

    assert_eq!(ended, Ended::Expired);
    assert_eq!(started.elapsed().as_secs(), 300);
    assert_eq!(notices, [Notice::Unreachable]);
}

#[tokio::test(start_paused = true)]
async fn it_says_that_the_journal_asked_and_a_made_up_yes_leaves_the_line_to_run_out() {
    let folder = Folder::open(place()).unwrap();
    let mut window = typed("Laptop\n\n\n\n\n\nn\n");
    let line = line_of("journal", &Signer::new());
    let met = meet(&mut window, folder, line, &Recorded::default(), 7).unwrap().unwrap();
    let (journal, calls) = mpsc::channel(4);
    let mut keeper = met.keeper;
    let mut with = running(true);
    let mut notices = Vec::new();

    with.asked = Some(met.asked);

    let asking = async {
        let (status, body) = whole(ask(&journal, "GET", "/enroll", Vec::new()).await);

        assert_eq!((status, Enroll::read(&body).unwrap().name.as_str()), (200, "Laptop"));
        assert_eq!(whole(ask(&journal, "PUT", "/yes", b"made up".to_vec()).await).0, 403);
    };
    let (ended, ()) = tokio::join!(run(&mut keeper, MadeUp(Some(calls)), with, |notice| notices.push(notice)), asking);

    assert_eq!(ended, Ended::Expired);
    assert_eq!(notices.first(), Some(&Notice::Asked));
}

#[tokio::test(start_paused = true)]
async fn a_kept_yes_ends_the_first_meeting() {
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&place(), &signer, &key);
    let (journal, calls) = mpsc::channel(4);
    let yes = signer.yes(&key.digest(), MEETING, journal_machine::now());
    let (ended, answered) = tokio::join!(run(&mut keeper, MadeUp(Some(calls)), running(true), |_| {}), async {
        whole(ask(&journal, "PUT", "/yes", yes).await).0
    });

    assert_eq!((ended, answered), (Ended::Met, 204));
}

#[tokio::test]
async fn the_commands_of_the_user_reach_the_one_program_that_runs() {
    let path = place();
    let folder = Folder::open(path.clone()).unwrap();
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&path, &signer, &key);

    keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW);

    let listener = control::listen(&folder).await.unwrap().unwrap();
    let mut with = running(false);

    with.control = Some(listener);

    let asking = async {
        let status = control::ask(&folder, Word::Status).await.unwrap();

        assert!(status.contains(r#""since":7"#), "{status}");
        assert!(control::listen(&folder).await.unwrap().is_none(), "a second one starts");

        folder.served().write_json(Allowed::FILE, &Allowed { places: 1, ..Allowed::default() }).unwrap();
        control::ask(&folder, Word::Allow).await.unwrap();
        control::ask(&folder, Word::Stop).await.unwrap();
    };
    let (ended, ()) = tokio::join!(run(&mut keeper, MadeUp(None), with, |_| {}), asking);
    let (_, hello) = whole(keeper.answer("GET", "/hello?connection=1", b"", NOW));

    assert_eq!(ended, Ended::Stopped);
    assert_eq!(wire::Hello::read(&hello).unwrap().places, 1);
}

#[tokio::test]
async fn the_program_for_an_earlier_journal_ends_before_the_new_one_is_kept() {
    let (old, new) = (Signer::new(), Signer::new());
    let (old_key, new_key) = (MachineKey::make().unwrap(), MachineKey::make().unwrap());
    let path = place();
    let folder = Folder::open(path.clone()).unwrap();
    let mut left = keeper(&path, &old, &old_key);
    let now = journal_machine::now();

    assert_eq!(whole(left.answer("PUT", "/yes", &old.yes(&old_key.digest(), MEETING, now), now)).0, 204);

    let mut with = running(false);

    with.control = control::listen(&folder).await.unwrap();

    let mut met = keeper(&path, &new, &new_key);
    let (journal, calls) = mpsc::channel(4);
    let meeting = async {
        let yes = new.yes(&new_key.digest(), MEETING, now);
        let (ended, answered) = tokio::join!(run(&mut met, MadeUp(Some(calls)), running(true), |_| {}), async {
            whole(ask(&journal, "PUT", "/yes", yes).await).0
        });

        assert_eq!((ended, answered), (Ended::Met, 204));
    };
    let (ended, ()) = tokio::join!(run(&mut left, MadeUp(None), with, |_| {}), meeting);

    assert_eq!(ended, Ended::Stopped);

    let kept = MachineKey::read(&folder.served()).unwrap().unwrap();

    assert_eq!(kept.digest(), new_key.digest());
}

#[tokio::test]
async fn a_pause_sent_over_the_socket_leaves_the_journal_no_place() {
    let path = place();
    let folder = Folder::open(path.clone()).unwrap();
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&path, &signer, &key);

    keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, NOW), NOW);

    let (_, before) = whole(keeper.answer("GET", "/hello?connection=1", b"", journal_machine::now()));

    assert_ne!(wire::Hello::read(&before).unwrap().places, 0);

    let mut with = running(false);

    with.control = control::listen(&folder).await.unwrap();

    let asking = async {
        folder.served().write_json("pause.json", &(journal_machine::now() + 3_600)).unwrap();

        let answered = control::ask(&folder, Word::Pause).await;

        control::ask(&folder, Word::Stop).await;
        answered
    };
    let both = async { tokio::join!(run(&mut keeper, MadeUp(None), with, |_| {}), asking) };
    let (_, answered) =
        tokio::time::timeout(Duration::from_secs(20), both).await.expect("the pause or stop never ended");
    let (_, hello) = whole(keeper.answer("GET", "/hello?connection=2", b"", journal_machine::now()));

    assert!(answered.is_some(), "the program gave no answer to the pause");
    assert_eq!(wire::Hello::read(&hello).unwrap().places, 0);
}

#[tokio::test]
async fn a_pause_is_said_only_when_the_running_program_answered_or_none_runs() {
    let home = place();
    let folder = Folder::open(home.join(".config/journal/machine")).unwrap();
    let signer = Signer::new();

    folder.serve(&[(Journal::FILE, serde_json::to_vec(&journal(&signer)).unwrap())]).unwrap();

    let is_paused = text("paused", &[("number", "40")]);

    assert!(paused(&home).await.contains(&is_paused));

    let listener = control::listen(&folder).await.unwrap().unwrap();
    let hangs_up = tokio::spawn(async move { while listener.accept().await.is_ok() {} });
    let said = paused(&home).await;

    hangs_up.abort();
    assert!(said.contains(&text("pause_unanswered", &[])), "{said}");
    assert!(!said.contains(&is_paused), "{said}");
}

#[tokio::test]
async fn status_names_the_owner_the_line_gave_and_says_when_none_is_known() {
    let home = place();
    let folder = Folder::open(home.join(".config/journal/machine")).unwrap();
    let journal = serde_json::to_vec(&journal(&Signer::new())).unwrap();

    folder.serve(&[(Journal::FILE, journal.clone())]).unwrap();

    assert!(printed(&home, &["status"]).await.contains(&text("status_owner_unknown", &[])));

    let owner = Owner::of("01mb0000000000000000000002".to_owned(), "Ada\u{1b}[2J Lovelace ").unwrap();

    folder.serve(&[(Journal::FILE, journal), (Owner::FILE, serde_json::to_vec(&owner).unwrap())]).unwrap();

    let said = printed(&home, &["status"]).await;

    assert!(said.contains("Owner: Ada[2J Lovelace\n"), "{said:?}");
}

/// What the built program prints for a pause of 40 minutes, run in that home.
async fn paused(home: &Path) -> String {
    printed(home, &["pause", "40"]).await
}

/// What the built program prints for these words, run in that home.
async fn printed(home: &Path, words: &[&str]) -> String {
    let mut command = Command::new(env!("CARGO_BIN_EXE_journal-machine"));

    command.args(words).env("HOME", home).env_remove("XDG_CONFIG_HOME");

    let run = tokio::task::spawn_blocking(move || command.output().unwrap());
    let output = tokio::time::timeout(Duration::from_secs(20), run).await.expect("the command never ended");

    String::from_utf8(output.unwrap().stdout).unwrap()
}

#[tokio::test(start_paused = true)]
async fn a_program_that_does_not_answer_a_stop_is_said_to_run_still() {
    let folder = Folder::open(place()).unwrap();

    assert!(control::stop(&folder).await);

    let _silent = control::listen(&folder).await.unwrap().unwrap();

    assert!(!control::stop(&folder).await);
}
