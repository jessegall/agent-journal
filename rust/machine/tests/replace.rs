//! A newer program is taken only when everything holds, and the one that runs stays and says why it was not.

#![allow(clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

mod common;
#[path = "common/socket.rs"]
mod socket;

use std::os::unix::fs::PermissionsExt as _;
use std::path::{Path, PathBuf};
use std::process::Command;
use std::sync::Arc;
use std::sync::atomic::{AtomicBool, Ordering};
use std::time::Duration;

use common::{MEETING, NOW, Signer, keeper, place, started_again, whole};
use journal_machine::control::{self, Word};
use journal_machine::meeting::{Ended, Running, run};
use journal_machine::{
    Allowed, Answer, Call, Calls, Clock, DockerAt, Folder, Highest, Keeper, MachineKey, PROGRAM_FILE, Refused, Seals,
    Transport, Trial, Unreachable, prepare, system_built_for,
};
use laravel::testing::MakesHttpRequests as _;
use seal::{Sealed, Source, Trust, Versions};
use socket::{Reports, front_key, journal_key, next_report, proxy};
use tokio::net::TcpListener;
use tokio::sync::{mpsc, oneshot};
use wire::{Digest, Release, System, Version};

/// A moment at which the keys of the fixtures hold.
const KEYS_TIME: u64 = 1_798_500_000;

/// The root an older program brought, from before the keys changed three times.
const OLD_ROOT: &[u8] = include_bytes!("../../seal/tests/fixtures/tuf/13.root.json");

/// The newest root of the fixtures.
const NEW_ROOT: &[u8] = include_bytes!("../../seal/tests/fixtures/tuf/16.root.json");

/// A real seal of another project.
const THEIR_SEAL: &[u8] = include_bytes!("../../seal/tests/fixtures/coop.json");

/// The seal the stand-in takes: none of our own workflow exists before the first release.
const OUR_SEAL: &[u8] = b"the seal of our workflow";

/// Checks the keys with the real chain of the fixtures. It takes `OUR_SEAL` for any list, and judges every other seal
/// as the program does.
#[derive(Clone, Copy)]
struct Stand {
    pinned: &'static [u8],
    time: u64,
}

impl Default for Stand {
    fn default() -> Self {
        Self { pinned: OLD_ROOT, time: KEYS_TIME }
    }
}

struct Judge(Trust);

impl Sealed for Judge {
    fn check(&self, bytes: &[u8], bundle: &str) -> Result<(), seal::Refusal> {
        if bundle.as_bytes() == OUR_SEAL { Ok(()) } else { self.0.check_from(bytes, bundle, &Source::OURS) }
    }
}

impl Seals for Stand {
    type Seal = Judge;

    async fn read(&self, folder: &Path, _: u64, floor: Versions) -> Result<(Judge, Versions), seal::Refusal> {
        let trust = Trust::read_from(folder, self.pinned, self.time, floor).await?;
        let versions = trust.versions();

        Ok((Judge(trust), versions))
    }
}

fn version(text: &str) -> Version {
    Version::try_from(text.to_owned()).unwrap()
}

/// The keys of Sigstore as the journal sends them.
fn keys() -> Vec<(String, Vec<u8>)> {
    let folder = Path::new(env!("CARGO_MANIFEST_DIR")).join("../seal/tests/fixtures/tuf");
    let mut names = vec!["14.root.json", "15.root.json", "16.root.json", "timestamp.json", "166.snapshot.json"]
        .into_iter()
        .map(|name| (name.to_owned(), folder.join(name)))
        .collect::<Vec<_>>();

    names.push(("14.targets.json".to_owned(), folder.join("14.targets.json")));

    for target in std::fs::read_dir(folder.join("targets")).unwrap().flatten() {
        names.push((target.file_name().into_string().unwrap(), target.path()));
    }

    names.into_iter().map(|(name, path)| (format!("tuf-{name}"), std::fs::read(path).unwrap())).collect()
}

fn file_of(system: System) -> &'static str {
    seal::PROGRAMS.iter().find(|(candidate, _)| *candidate == system).unwrap().1
}

fn own_file() -> &'static str {
    file_of(system_built_for().unwrap())
}

/// A program that answers `check` as this script says.
fn script(body: &str) -> Vec<u8> {
    format!("#!/bin/sh\n{body}\n").into_bytes()
}

/// What the journal offers: the files of a release and the version it wants.
struct Offered {
    version: &'static str,
    program: Vec<u8>,
    files: Vec<(String, Vec<u8>)>,
    /// The digest of the list as it was released, which the journal signs.
    list: Digest,
}

fn release(version: &'static str) -> Offered {
    release_of(version, script(&format!("echo {version}")))
}

fn release_of(version: &'static str, program: Vec<u8>) -> Offered {
    let own = system_built_for().unwrap();
    let entries: Vec<String> = seal::PROGRAMS
        .iter()
        .map(|(system, name)| {
            let bytes = if *system == own { program.clone() } else { name.as_bytes().to_vec() };
            let key = name.trim_start_matches("journal-machine-");

            format!(r#""{key}":{{"length":{},"digest":"{}"}}"#, bytes.len(), Digest::of(&bytes).as_str())
        })
        .collect();
    let manifest = format!(
        r#"{{"product":"journal-machine","version":"{version}","protocol":1,"lowest":"1.0.0","files":{{{}}}}}"#,
        entries.join(",")
    );
    let list = Digest::of(manifest.as_bytes());
    let mut files = vec![
        ("manifest.json".to_owned(), manifest.into_bytes()),
        ("seal.json".to_owned(), OUR_SEAL.to_vec()),
        (own_file().to_owned(), program.clone()),
    ];

    files.extend(keys());

    Offered { version, program, files, list }
}

impl Offered {
    fn without(mut self, name: &str) -> Self {
        self.files.retain(|(candidate, _)| candidate != name);
        self
    }

    fn with(mut self, name: &str, bytes: &[u8]) -> Self {
        self = self.without(name);
        self.files.push((name.to_owned(), bytes.to_vec()));
        self
    }

    /// One byte of the file changed on its way to the disk.
    fn changed(mut self, name: &str) -> Self {
        let file = self.files.iter_mut().find(|(candidate, _)| candidate.ends_with(name)).unwrap();
        let middle = file.1.len() / 2;

        file.1[middle] ^= 1;
        self
    }

    /// The body of `PUT /program`, signed for this meeting at this time.
    fn body(&self, signer: &Signer, signed_at: u64) -> Vec<u8> {
        let text = format!(
            r#"{{"machine":"{}","meeting":"{MEETING}","version":"{}","list":"{}","signed_at":{signed_at}}}"#,
            common::MACHINE,
            self.version,
            self.list.as_str()
        );
        let mut body = signer.sign("program", &text);

        for (name, bytes) in &self.files {
            body.extend_from_slice(format!("{name} {}\n", bytes.len()).as_bytes());
            body.extend_from_slice(bytes);
        }

        body
    }
}

/// The program that runs in these tests: older than each release they offer.
fn older() -> Release {
    Release { version: version("1.0.0"), lowest: version("1.0.0"), protocol: 1 }
}

/// The keeper made from what the folder holds, by the program before.
fn restarted(path: &Path) -> Keeper {
    let mut keeper = started_again(path);

    keeper.runs_as(older());
    keeper
}

/// A machine that has its yes.
struct Machine {
    path: PathBuf,
    signer: Signer,
    keeper: Keeper,
}

fn machine() -> Machine {
    let path = place();
    let signer = Signer::new();
    let key = MachineKey::make().unwrap();
    let mut keeper = keeper(&path, &signer, &key);

    keeper.runs_as(older());
    assert_eq!(whole(keeper.answer("PUT", "/yes", &signer.yes(&key.digest(), MEETING, KEYS_TIME), KEYS_TIME)).0, 204);

    Machine { path, signer, keeper }
}

impl Machine {
    fn folder(&self) -> Folder {
        Folder::open(self.path.clone()).unwrap()
    }

    /// The program that runs is this one from here on.
    fn runs(&mut self, running: &str, lowest: &str) {
        self.keeper.runs_as(Release { version: version(running), protocol: 1, lowest: version(lowest) });
    }

    /// Offers the body as the run of the program does, without becoming the new one.
    async fn offer(&mut self, seals: Stand, body: &[u8]) -> Result<PathBuf, String> {
        let offer = match self.keeper.offer_program(body, KEYS_TIME) {
            Ok(offer) => offer,
            Err(answer) => return Err(String::from_utf8(whole(answer).1).unwrap()),
        };
        let against = self.keeper.against(KEYS_TIME).unwrap();

        match prepare(&seals, &self.folder(), &offer, against).await {
            Ok(prepared) => {
                self.keeper.accept(&prepared, self.own_program()).unwrap();
                Ok(prepared.path)
            }
            Err(refused) => Err(String::from_utf8(whole(self.keeper.refuse(refused)).1).unwrap()),
        }
    }

    fn own_program(&self) -> PathBuf {
        let path = self.path.join("running");

        std::fs::write(&path, b"the program before").unwrap();
        path
    }

    async fn refuses(&mut self, seals: Stand, release: Offered, refused: Refused) {
        let body = release.body(&self.signer, KEYS_TIME);

        self.refuses_body(seals, &body, refused).await;
    }

    /// The offer is refused with this reason, nothing of it stays, and the machine says which version runs and why.
    async fn refuses_body(&mut self, seals: Stand, body: &[u8], refused: Refused) {
        let why = journal_machine::Texts::default().of(refused.text(), &[]);
        let running = String::from(self.keeper.release().version);

        assert_eq!(self.offer(seals, body).await, Err(why.clone()));
        assert!(!self.path.join("program").join(".stage").exists());
        assert!(std::fs::read_dir(self.path.join("program")).map_or(true, |mut kept| kept.next().is_none()));
        assert!(!self.path.join(Trial::FILE).exists());

        let status = self.keeper.status(KEYS_TIME);

        assert_eq!((status["version"].as_str(), status["refused"].as_str()), (Some(&*running), Some(refused.text())));
        assert_eq!(status["since"], 7);

        let (_, hello) = whole(self.keeper.answer("GET", "/hello?connection=1", b"", KEYS_TIME));

        assert_eq!(wire::Hello::read(&hello).unwrap().update_refused, Some(why));
    }

    fn highest(&self) -> Highest {
        self.folder().served().read_json(Highest::FILE).unwrap().unwrap()
    }
}

#[tokio::test]
async fn a_machine_that_was_off_while_the_keys_changed_is_updated_afterwards() {
    let mut machine = machine();
    let body = release("1.1.0").body(&machine.signer, KEYS_TIME);
    let path = machine.offer(Stand::default(), &body).await.unwrap();

    assert_eq!(std::fs::read(&path).unwrap(), release("1.1.0").program);
    assert_eq!(path, machine.path.join("program/1.1.0").join(PROGRAM_FILE));
    assert_eq!(std::fs::metadata(&path).unwrap().permissions().mode() & 0o777, 0o700);

    let highest = machine.highest();

    assert_eq!(highest.keys.root(), 16);
    assert_eq!(highest.program, None, "the number goes up only once the new one runs");

    let trial: Trial = machine.folder().read_json(Trial::FILE).unwrap().unwrap();

    assert_eq!((trial.to, trial.from), (version("1.1.0"), version("1.0.0")));
}

#[tokio::test]
async fn a_program_that_is_not_signed_by_the_journal_never_runs() {
    let mut machine = machine();
    let body = release("1.1.0").body(&Signer::new(), KEYS_TIME);

    machine.refuses_body(Stand::default(), &body, Refused::NotSigned).await;
}

#[tokio::test]
async fn a_program_without_a_seal_or_with_the_seal_of_another_never_runs() {
    let mut machine = machine();

    machine.refuses(Stand::default(), release("1.1.0").without("seal.json"), Refused::Seal).await;
    machine.refuses(Stand::default(), release("1.1.0").with("seal.json", b"{}"), Refused::Seal).await;
    machine.refuses(Stand::default(), release("1.1.0").with("seal.json", THEIR_SEAL), Refused::Seal).await;
}

#[tokio::test]
async fn a_program_for_another_system_never_runs() {
    let mut machine = machine();
    let own = system_built_for().unwrap();
    let (_, other) = seal::PROGRAMS.iter().find(|(system, _)| *system != own).unwrap();
    let swapped = release("1.1.0").with(own_file(), other.as_bytes());

    machine.refuses(Stand::default(), swapped, Refused::OtherSystem).await;

    let only_another = release("1.1.0").without(own_file()).with(other, other.as_bytes());

    machine.refuses(Stand::default(), only_another, Refused::OtherSystem).await;
}

#[tokio::test]
async fn a_version_that_is_not_higher_or_below_the_lowest_never_runs() {
    let mut machine = machine();

    machine.refuses(Stand::default(), release("1.0.0"), Refused::NotNewer).await;
    machine.runs("1.0.0", "1.2.0");
    machine.refuses(Stand::default(), release("1.1.0"), Refused::BelowLowest).await;
}

#[tokio::test]
async fn a_wrong_clock_and_keys_that_expired_are_a_no() {
    let mut machine = machine();
    let ahead = release("1.1.0").body(&machine.signer, KEYS_TIME + 3_600);

    machine.refuses_body(Stand::default(), &ahead, Refused::Clock).await;

    let late = Stand { time: KEYS_TIME + 60 * 86_400, ..Stand::default() };

    machine.refuses(late, release("1.1.0"), Refused::Keys).await;
}

#[tokio::test]
async fn a_root_that_is_left_out_is_a_no() {
    let mut machine = machine();

    machine.refuses(Stand::default(), release("1.1.0").without("tuf-15.root.json"), Refused::Keys).await;

    // The keys before the gap still hold here, so only the number of the roots that were sent tells of it.
    let current = Stand { pinned: NEW_ROOT, ..Stand::default() };
    let gap = release("1.1.0").with("tuf-18.root.json", NEW_ROOT);

    machine.refuses(current, gap, Refused::MissingRoot).await;
}

#[tokio::test]
async fn a_lower_number_of_any_of_the_keys_is_a_no() {
    for floor in [
        r#"{"root":17}"#,
        r#"{"root":0,"timestamp":1000000000}"#,
        r#"{"root":0,"snapshot":1000000}"#,
        r#"{"root":0,"targets":1000}"#,
    ] {
        let mut machine = machine();
        let mut keys = serde_json::json!({"root": 0, "timestamp": 0, "snapshot": 0, "targets": 0});

        keys.as_object_mut()
            .unwrap()
            .extend(serde_json::from_str::<serde_json::Map<String, serde_json::Value>>(floor).unwrap());

        let highest = serde_json::json!({"signed_at": KEYS_TIME, "keys": keys});

        machine.folder().served().write_json(Highest::FILE, &highest).unwrap();
        machine.keeper = restarted(&machine.path);

        let why = journal_machine::Texts::default().of(Refused::OldKeys.text(), &[]);
        let body = release("1.1.0").body(&machine.signer, KEYS_TIME);

        assert_eq!(machine.offer(Stand::default(), &body).await, Err(why), "{floor}");
    }
}

#[tokio::test]
async fn the_next_program_takes_the_numbers_over_and_takes_nothing_lower() {
    let mut machine = machine();
    let body = release("1.2.0").body(&machine.signer, KEYS_TIME);

    machine.offer(Stand::default(), &body).await.unwrap();

    let before = machine.highest();

    machine.keeper = restarted(&machine.path);
    machine.runs("1.2.0", "1.0.0");
    machine.keeper.has_started().unwrap();

    let after = machine.highest();

    assert_eq!(after.keys, before.keys);
    assert_eq!(after.program, Some(version("1.2.0")));

    machine.keeper = restarted(&machine.path);

    let older = release("1.1.0").body(&machine.signer, KEYS_TIME);
    let why = journal_machine::Texts::default().of(Refused::NotNewer.text(), &[]);

    assert_eq!(machine.offer(Stand::default(), &older).await, Err(why));
}

#[tokio::test]
async fn one_byte_changed_in_what_lies_on_the_disk_is_a_no() {
    let mut machine = machine();

    machine.refuses(Stand::default(), release("1.1.0").changed("manifest.json"), Refused::List).await;
    machine.refuses(Stand::default(), release("1.1.0").changed(own_file()), Refused::Changed).await;

    for keys_file in ["16.root.json", "timestamp.json", "166.snapshot.json", "14.targets.json", "trusted_root.json"] {
        // The body names the digest of the list, so only the file of the keys differs.
        let body = release("1.1.0").body(&machine.signer, KEYS_TIME);
        let changed = release("1.1.0").changed(keys_file).body(&machine.signer, KEYS_TIME);

        assert_ne!(body, changed);
        machine.refuses_body(Stand::default(), &changed, Refused::Keys).await;
    }
}

#[tokio::test]
async fn a_new_program_that_does_not_start_is_not_taken() {
    let mut machine = machine();

    for program in [script("exit 1"), script("echo 9.9.9"), b"no program at all".to_vec()] {
        machine.refuses(Stand::default(), release_of("1.1.0", program), Refused::NoStart).await;
    }
}

#[test]
fn the_one_before_comes_back_only_as_it_was_and_while_it_is_allowed() {
    let path = place();

    std::fs::create_dir_all(&path).unwrap();

    let before = path.join("before");

    std::fs::write(&before, b"the program before").unwrap();

    let trial = Trial::of(version("1.2.0"), version("1.1.0"), before.clone()).unwrap();

    assert_eq!(trial.back(version("1.1.0")), Some(before.as_path()));
    assert_eq!(trial.back(version("1.1.1")), None);

    std::fs::write(&before, b"the program beforf").unwrap();

    assert_eq!(trial.back(version("1.0.0")), None);
}

/// A transport that hands out the calls of the test once, and notes that it was closed.
struct MadeUp(Option<mpsc::Receiver<Call>>, Arc<AtomicBool>);

struct Handed(mpsc::Receiver<Call>, Arc<AtomicBool>);

impl Calls for Handed {
    async fn next(&mut self) -> Option<Call> {
        self.0.recv().await
    }

    async fn close(&mut self) {
        self.1.store(true, Ordering::SeqCst);
    }
}

impl Transport for MadeUp {
    type Calls = Handed;

    async fn open(&mut self) -> Result<Handed, Unreachable> {
        let closed = self.1.clone();

        self.0.take().map(|calls| Handed(calls, closed)).ok_or(Unreachable)
    }
}

async fn ask(journal: &mpsc::Sender<Call>, body: Vec<u8>) -> oneshot::Receiver<Answer> {
    let (reply, answered) = oneshot::channel();
    let call = Call { method: "PUT".to_owned(), target: "/program".to_owned(), body, reply };

    journal.send(call).await.unwrap();
    answered
}

fn running(folder: &Folder, control: Option<tokio::net::UnixListener>) -> Running<Stand> {
    Running {
        control,
        asked: None,
        docker: DockerAt(None),
        ends_once_met: false,
        seals: Stand::default(),
        program: folder.file("running"),
    }
}

#[tokio::test]
async fn a_program_that_holds_is_answered_the_connection_is_closed_and_it_takes_the_place() {
    let mut machine = machine();
    let folder = machine.folder();

    machine.own_program();

    let (journal, calls) = mpsc::channel(4);
    let closed = Arc::new(AtomicBool::new(false));
    let body = release("1.1.0").body(&machine.signer, journal_machine::now());
    let transport = MadeUp(Some(calls), closed.clone());
    let (ended, answered) = tokio::join!(run(&mut machine.keeper, transport, running(&folder, None), |_| {}), async {
        whole(ask(&journal, body).await.await.unwrap()).0
    });

    assert_eq!(answered, 204);
    assert_eq!(ended, Ended::Replaced(machine.path.join("program/1.1.0").join(PROGRAM_FILE)));
    assert!(closed.load(Ordering::SeqCst));
}

#[tokio::test]
async fn over_a_real_socket_a_wrong_signature_leaves_the_old_program_running_and_a_valid_offer_replaces_it() {
    let home = place();
    let folder = Folder::open(home.join(".config/journal/machine")).unwrap();
    std::fs::write(folder.file("running"), b"the program before").unwrap();
    std::fs::write(home.join("to-service"), "trial").unwrap();
    let (tls, pin) = front_key(&home.join("front"));
    let (pem, digest) = journal_key();
    let key = MachineKey::make().unwrap();
    let signer = Signer::new();
    let hub = Arc::new(connections::Hub::default());
    let (send, mut reports) = mpsc::unbounded_channel();
    let service = connections::Connections::new(hub.clone(), Reports(send));
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let address = listener.local_addr().unwrap();
    let service = tokio::spawn(connections::listen(listener, service, std::sync::Arc::default()));
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let front = listener.local_addr().unwrap();
    let proxy = tokio::spawn(proxy(listener, tls, address));
    let known = serde_json::json!({
        "revision": 1, "doors": { "network": true }, "lines": [], "journal_key": pem,
        "machines": [{ "id": common::MACHINE, "key": key.digest().as_str(), "events_from": 1, "is_online": false }]
    });
    assert!(hub.take(serde_json::from_value(known).unwrap()));

    let mut journal = common::journal(&signer);
    journal.address = format!("wss://{front}/connect");
    journal.pin = Some(pin);
    journal.journal_key = digest;
    let signed_at = journal_machine::now();
    let mut keeper =
        Keeper::new(folder.clone(), journal, key.clone(), Allowed::default(), Clock { built_at: 1 }, 7).unwrap();
    let yes = signer.yes(&key.digest(), MEETING, signed_at);
    assert_eq!(whole(keeper.answer("PUT", "/yes", &yes, signed_at)).0, 204);
    keeper.runs_as(Release { version: version("1.0.0"), lowest: version("1.0.0"), protocol: 1 });
    let transport = keeper.transport();
    let control = control::listen(&folder).await.unwrap();
    let app = connections::configure(hub, connections::Secrets::in_folder(home.clone()))
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .create();
    let uri = format!("/machines/{}/program", common::MACHINE);
    let offered = release("1.1.0");
    let machine = run(&mut keeper, transport, running(&folder, control), |_| {});
    let journal = async {
        next_report(&mut reports, "event").await;

        app.put(&uri)
            .header("authorization", "Bearer trial")
            .header("content-type", "application/octet-stream")
            .body(offered.body(&Signer::new(), signed_at))
            .await
            .assert_status(200)
            .assert_json_path("status", 422);

        let output = tokio::task::spawn_blocking({
            let home = home.clone();

            move || built(&home, "status")
        })
        .await
        .unwrap();
        let status = String::from_utf8(output.stdout).unwrap();
        let refusal = journal_machine::Texts::default().of(Refused::NotSigned.text(), &[]);

        assert!(output.status.success());
        assert!(status.contains("Version 1.0.0 · Running"), "{status}");
        assert!(status.contains(&refusal), "{status}");
        assert!(!folder.file(Trial::FILE).exists());

        app.put(&uri)
            .header("authorization", "Bearer trial")
            .header("content-type", "application/octet-stream")
            .body(offered.body(&signer, signed_at))
            .await
            .assert_status(200)
            .assert_json_path("status", 204);
    };
    let (ended, ()) =
        tokio::time::timeout(Duration::from_secs(15), async { tokio::join!(machine, journal) }).await.unwrap();
    let selected = folder.file("program/1.1.0").join(PROGRAM_FILE);

    assert_eq!(ended, Ended::Replaced(selected.clone()));
    assert_eq!(std::fs::read(selected).unwrap(), offered.program);
    proxy.abort();
    service.abort();
    std::fs::remove_dir_all(home).unwrap();
}

#[tokio::test]
async fn a_stop_during_an_update_ends_the_program_and_a_second_offer_is_turned_away() {
    let mut machine = machine();
    let folder = machine.folder();

    machine.own_program();

    let (journal, calls) = mpsc::channel(4);
    let listener = control::listen(&folder).await.unwrap().unwrap();
    // Its check never ends by itself.
    let slow = release_of("1.1.0", script("exec tail -f /dev/null"));
    let now = journal_machine::now();
    let transport = MadeUp(Some(calls), Arc::default());
    let both = async {
        tokio::join!(run(&mut machine.keeper, transport, running(&folder, Some(listener)), |_| {}), async {
            let _first = ask(&journal, slow.body(&machine.signer, now)).await;
            let second = ask(&journal, release("1.2.0").body(&machine.signer, now)).await;

            assert_eq!(whole(second.await.unwrap()).0, 409);
            control::ask(&folder, Word::Stop).await.unwrap();
        })
    };
    let (ended, ()) =
        tokio::time::timeout(Duration::from_secs(20), both).await.expect("the stop or the second offer never came");

    assert_eq!(ended, Ended::Stopped);
    assert!(!folder.file(Trial::FILE).exists());
    assert_eq!(machine.highest().program, None);
}

/// The built program, run in a home of its own.
fn built(home: &Path, word: &str) -> std::process::Output {
    Command::new(env!("CARGO_BIN_EXE_journal-machine"))
        .arg(word)
        .env("HOME", home)
        .env_remove("XDG_CONFIG_HOME")
        .output()
        .unwrap()
}

/// A home whose program has a journal it cannot read, tried from a program before that leaves a mark when it runs.
fn tried(from_bytes: Option<&[u8]>) -> (PathBuf, PathBuf) {
    let home = place();
    let folder = Folder::open(home.join(".config/journal/machine")).unwrap();
    let before = folder.file("before");
    let mark = home.join("came-back");

    std::fs::write(&before, script(&format!("echo \"$1\" > '{}'", mark.display()))).unwrap();
    std::fs::set_permissions(&before, std::fs::Permissions::from_mode(0o700)).unwrap();

    let trial = Trial::of(Release::built().unwrap().version, version("1.0.0"), before.clone()).unwrap();

    folder.write_json(Trial::FILE, &trial).unwrap();
    folder.serve(&[("journal.json", b"not what it should hold".to_vec())]).unwrap();

    if let Some(bytes) = from_bytes {
        std::fs::write(&before, bytes).unwrap();
    }

    (home, mark)
}

#[test]
fn a_new_program_that_does_not_come_as_far_as_running_becomes_the_one_before_again() {
    let (home, mark) = tried(None);

    built(&home, "run");

    assert_eq!(std::fs::read_to_string(&mark).unwrap(), "run\n");

    let status = String::from_utf8(built(&home, "status").stdout).unwrap();

    let version = String::from(Release::built().unwrap().version);

    assert!(status.contains(&format!("Version {version} · Not running")), "{status}");
    assert!(status.contains("Couldn’t update · The new version doesn’t start"), "{status}");
}

#[test]
fn a_program_before_that_is_not_as_it_was_is_not_started_again() {
    let (home, mark) = tried(Some(b"#!/bin/sh\ntrue\n"));

    built(&home, "run");

    assert!(!mark.exists());
    assert_eq!(std::fs::read(home.join(".config/journal/machine/before")).unwrap(), b"#!/bin/sh\ntrue\n");
}

#[tokio::test]
async fn a_machine_without_a_yes_takes_no_program() {
    let signer = Signer::new();
    let mut fresh = keeper(&place(), &signer, &MachineKey::make().unwrap());
    let body = release("1.1.0").body(&signer, NOW);

    assert!(matches!(fresh.offer_program(&body, NOW), Err(Answer::Whole { status: 404, .. })));
}
