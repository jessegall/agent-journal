//! A folder of its own, a journal that signs as PHP does, and a system that notes what it was asked to run.

#![allow(dead_code, clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

use std::path::PathBuf;
use std::sync::Mutex;
use std::sync::atomic::{AtomicU32, Ordering};

use aws_lc_rs::rand::SystemRandom;
use aws_lc_rs::signature::{Ed25519KeyPair, KeyPair as _};
use base64::Engine as _;
use base64::engine::general_purpose::STANDARD;
use journal_machine::{Allowed, Answer, Clock, Folder, Journal, Keeper, MachineKey, System, Texts};
use wire::{Digest, MeetingId};

pub const MACHINE: &str = "01mb0000000000000000000001";
pub const MEETING: &str = "01mb0000000000000000000009";
pub const NOW: u64 = 4_000_000_000;

/// A place for one test, which does not exist yet.
pub fn place() -> PathBuf {
    static TAKEN: AtomicU32 = AtomicU32::new(0);

    let name = format!("jm-{}-{}", std::process::id(), TAKEN.fetch_add(1, Ordering::SeqCst));
    let path = std::env::temp_dir().join(name);

    std::fs::remove_dir_all(&path).ok();

    path
}

/// What the program says under the key, which has to have a text.
pub fn text(key: &str, values: &[(&str, &str)]) -> String {
    let text = Texts::default().of(key, values);

    assert_ne!(text, key, "no text");

    text
}

/// The order key of a journal.
pub struct Signer(Ed25519KeyPair);

impl Signer {
    pub fn new() -> Self {
        let pkcs8 = Ed25519KeyPair::generate_pkcs8(&SystemRandom::new()).unwrap();

        Self(Ed25519KeyPair::from_pkcs8(pkcs8.as_ref()).unwrap())
    }

    pub fn public(&self) -> String {
        STANDARD.encode(self.0.public_key().as_ref())
    }

    /// The body of a signed request: the word is signed and not sent.
    pub fn sign(&self, word: &str, text: &str) -> Vec<u8> {
        let signature = self.0.sign(format!("{word}\n{text}").as_bytes());

        format!("{}\n{text}\n", STANDARD.encode(signature.as_ref())).into_bytes()
    }

    pub fn yes(&self, key: &Digest, meeting: &str, signed_at: u64) -> Vec<u8> {
        let text = format!(
            r#"{{"machine":"{MACHINE}","meeting":"{meeting}","key":"{}","signed_at":{signed_at}}}"#,
            key.as_str()
        );

        self.sign("yes", &text)
    }

    /// A yes of protocol 2, which names the owner of the machine.
    pub fn owned_yes(&self, key: &Digest, meeting: &str, signed_at: u64) -> Vec<u8> {
        let text = format!(
            r#"{{"machine":"{MACHINE}","owner":"{MACHINE}","meeting":"{meeting}","key":"{}","signed_at":{signed_at}}}"#,
            key.as_str()
        );

        self.sign("yes", &text)
    }
}

pub fn journal(signer: &Signer) -> Journal {
    Journal {
        address: "wss://journal.example/connect".to_owned(),
        pin: None,
        journal_key: Digest::of(b"journal"),
        order_key: signer.public(),
        meeting: MeetingId::try_from(MEETING.to_owned()).unwrap(),
        yes: None,
        docker: None,
    }
}

/// A keeper at its first meeting, in this folder.
pub fn keeper(path: &std::path::Path, signer: &Signer, key: &MachineKey) -> Keeper {
    let folder = Folder::open(path.to_owned()).unwrap();

    Keeper::new(folder, journal(signer), key.clone(), Allowed::default(), Clock { built_at: 1 }, 7).unwrap()
}

/// The keeper the program makes from what the folder holds.
pub fn started_again(path: &std::path::Path) -> Keeper {
    let folder = Folder::open(path.to_owned()).unwrap();
    let journal: Journal = folder.served().read_json(Journal::FILE).unwrap().unwrap();
    let key = MachineKey::read(&folder.served()).unwrap().unwrap();

    Keeper::new(folder, journal, key, Allowed::default(), Clock { built_at: 1 }, 8).unwrap()
}

/// The status and body of an answer that is all there is.
pub fn whole(answer: Answer) -> (u16, Vec<u8>) {
    match answer {
        Answer::Whole { status, body } => (status, body),
        Answer::Lines(_) => panic!("lines"),
    }
}

/// The next event of a stream that was just opened.
pub fn line(answer: Answer) -> serde_json::Value {
    match answer {
        Answer::Lines(lines) => serde_json::from_slice(&lines.borrow()).unwrap(),
        Answer::Whole { status, .. } => panic!("status {status}"),
    }
}

/// Notes each program it is asked to run, and fails those that are named.
#[derive(Default)]
pub struct Recorded {
    pub asked: Mutex<Vec<String>>,
    pub missing: Vec<&'static str>,
}

impl System for Recorded {
    fn run(&self, program: &str, arguments: &[&str]) -> Option<String> {
        self.asked.lock().unwrap().push(format!("{program} {}", arguments.join(" ")));

        (!self.missing.contains(&program)).then(|| "unix:///nowhere/docker.sock".to_owned())
    }
}
