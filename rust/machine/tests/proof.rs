//! The proof of the machine against the service that lets it in.

#![allow(clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

use std::sync::Arc;
use std::sync::atomic::{AtomicBool, Ordering};

use aws_lc_rs::rand::SystemRandom;
use aws_lc_rs::signature::Ed25519KeyPair;
use base64::Engine as _;
use base64::engine::general_purpose::STANDARD;
use connections::{Answered, Away, Connections, Events, Hub, Journal, Link, Lost, Reply, Report, State};
use journal_machine::{MachineKey, prove};
use rustls::crypto::aws_lc_rs::sign::any_eddsa_type;
use rustls::pki_types::PrivatePkcs8KeyDer;
use serde_json::json;
use tokio::io::AsyncReadExt as _;
use wire::{Digest, Request};

struct Silent;

impl Journal for Silent {
    async fn state(&self) -> Result<State, Away> {
        Err(Away)
    }

    async fn report(&self, _: &Report, _: u64) -> Result<Answered, Away> {
        Err(Away)
    }
}

struct Nothing;

impl Events for Nothing {
    async fn next(&mut self) -> Result<Option<Vec<u8>>, Lost> {
        Err(Lost)
    }
}

impl Link for Nothing {
    type Events = Nothing;

    async fn ask(&self, _: Request, _: Vec<u8>, _: usize) -> Result<Reply, Lost> {
        Err(Lost)
    }

    async fn events(&self, _: u64) -> Result<Nothing, Lost> {
        Err(Lost)
    }

    async fn ping(&self) -> Result<(), Lost> {
        Err(Lost)
    }
}

/// Whether the service let this key in, and whether the machine took the journal that showed itself.
async fn met(known: &MachineKey, shown: &MachineKey, pinned_is_right: bool) -> (bool, bool) {
    let pkcs8 = Ed25519KeyPair::generate_pkcs8(&SystemRandom::new()).unwrap().as_ref().to_vec();
    let public = any_eddsa_type(&PrivatePkcs8KeyDer::from(pkcs8.clone())).unwrap().public_key().unwrap().to_vec();
    let pem = format!("-----BEGIN PRIVATE KEY-----\n{}\n-----END PRIVATE KEY-----\n", STANDARD.encode(&pkcs8));
    let state = json!({
        "revision": 1,
        "doors": { "front": null, "network": true },
        "machines": [{ "id": "01mb0000000000000000000001", "key": known.digest().as_str(), "events_from": 0,
            "is_online": false }],
        "lines": [],
        "journal_key": pem,
    });
    let hub = Arc::new(Hub::default());
    let service = Connections::new(hub.clone(), Silent);

    assert!(hub.take(serde_json::from_value(state).unwrap()));

    let (arrival, pass) = service.admit(&["network"], "journal.local", &[]).unwrap();
    let (near, far) = tokio::io::duplex(64 * 1024);
    let was_let_in = Arc::new(AtomicBool::new(false));
    let let_in = was_let_in.clone();
    let serving = tokio::spawn(service.meet(far, arrival, pass, move |_| async move {
        let_in.store(true, Ordering::SeqCst);
        None::<Nothing>
    }));
    let pinned = if pinned_is_right { Digest::of(&public) } else { Digest::of(b"another journal") };
    let took = match prove(near, shown, &pinned).await {
        Ok(mut stream) => {
            // The service says no only after the machine has sent its side.
            let mut rest = Vec::new();

            stream.read_to_end(&mut rest).await.ok();
            true
        }
        Err(_) => false,
    };

    serving.await.unwrap();

    (was_let_in.load(Ordering::SeqCst), took)
}

#[tokio::test(start_paused = true)]
async fn both_sides_let_in_only_the_key_they_know() {
    let key = MachineKey::make().unwrap();

    assert_eq!(met(&key, &key, true).await, (true, true));
    assert!(!met(&key, &MachineKey::make().unwrap(), true).await.0, "an unknown machine was let in");
    assert_eq!(met(&key, &key, false).await, (false, false), "another journal was taken");
}
