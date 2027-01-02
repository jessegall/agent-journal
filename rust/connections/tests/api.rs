//! What PHP asks of the service at its own port.

#![allow(clippy::unwrap_used, clippy::expect_used, clippy::indexing_slicing)]

mod common;

use std::path::PathBuf;
use std::sync::{Arc, OnceLock};

use common::{Key, MACHINE, Trial, program_side, state};
use connections::{Events, Hub, Link, Lost, Reply, Secrets, configure, configure_with_programs};
use laravel::Application;
use laravel::testing::prelude::*;
use wire::{Release, Request};

/// The secrets as the app writes them.
const TO_SERVICE: &str = "1111111111111111111111111111111111111111111111111111111111111111";

fn create() -> Application {
    static FOLDER: OnceLock<PathBuf> = OnceLock::new();

    let folder = FOLDER.get_or_init(|| {
        let folder = std::env::temp_dir().join(format!("connections-api-test-{}", std::process::id()));

        std::fs::create_dir_all(&folder).unwrap();
        std::fs::write(folder.join("to-service"), format!("{TO_SERVICE}\n")).unwrap();
        std::fs::write(folder.join("to-journal"), "2222").unwrap();

        folder
    });

    configure(Arc::new(Hub::default()), Secrets::in_folder(folder)).for_testing(env!("CARGO_MANIFEST_DIR")).create()
}

/// A state as PHP sends it, which never holds the journal's key.
fn told(revision: u64) -> serde_json::Value {
    let mut told = state(revision, &Key::new(), &[(MACHINE, &Key::new())], false);

    told.as_object_mut().unwrap().remove("journal_key");

    told
}

#[laravel::test(app = create)]
async fn a_request_without_the_secret_of_php_is_refused(app: Application) {
    app.put("/state").json(told(1)).await.assert_status(401);
    app.put("/state").header("authorization", "Bearer 2222").json(told(1)).await.assert_status(401);
}

#[laravel::test(app = create)]
async fn it_is_healthy_before_it_has_a_key_of_the_journal(app: Application) {
    app.get("/up").await.assert_status(200);
}

#[laravel::test(app = create)]
async fn a_state_older_than_the_one_held_is_refused(app: Application) {
    let bearer = format!("Bearer {TO_SERVICE}");

    app.put("/state").header("authorization", &bearer).json(told(3)).await.assert_status(204);
    app.put("/state").header("authorization", &bearer).json(told(2)).await.assert_status(409);
    app.put("/state").header("authorization", &bearer).json(told(3)).await.assert_status(204);
}

#[laravel::test(app = create)]
async fn a_state_with_the_journals_key_or_an_unknown_field_is_refused(app: Application) {
    let bearer = format!("Bearer {TO_SERVICE}");
    let with_key = state(1, &Key::new(), &[], false);
    let mut unknown = told(1);

    unknown["rights"] = serde_json::json!(true);

    app.put("/state").header("authorization", &bearer).json(with_key).await.assert_status(422);
    app.put("/state").header("authorization", &bearer).json(unknown).await.assert_status(422);
}

#[laravel::test(app = create)]
async fn a_yes_for_a_machine_without_a_connection_says_so(app: Application) {
    let bearer = format!("Bearer {TO_SERVICE}");

    app.put("/state").header("authorization", &bearer).json(told(1)).await.assert_status(204);
    let path = format!("/machines/{MACHINE}/yes");

    app.put(&path).header("authorization", &bearer).await.assert_status(422);
    app.put(&path).header("authorization", &bearer).json(serde_json::json!("signed")).await.assert_status(503);
}

#[tokio::test]
async fn an_unverified_release_never_replaces_files_already_kept() {
    let folder = std::env::temp_dir().join(format!("connections-program-{}", std::process::id()));
    let store = folder.join("programs");
    let kept = store.join("0.9.0");
    std::fs::create_dir_all(&kept).unwrap();
    std::fs::write(kept.join("manifest.json"), b"previous").unwrap();
    std::fs::write(folder.join("to-service"), TO_SERVICE).unwrap();
    let app = configure_with_programs(Arc::new(Hub::default()), Secrets::in_folder(&folder), store.clone())
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .create();
    let bearer = format!("Bearer {TO_SERVICE}");
    let transfer = "b".repeat(64);
    let version = String::from(Release::built().unwrap().version);
    let manifest = format!("/programs/{version}/manifest.json");

    app.put(&manifest).header("journal-program-transfer", &transfer).json("manifest").await.assert_status(401);
    app.put(&manifest)
        .header("authorization", &bearer)
        .header("journal-program-transfer", &transfer)
        .json("manifest")
        .await
        .assert_status(204);
    assert!(!store.join(&version).exists());
    app.post(format!("/programs/{version}/check"))
        .header("authorization", &bearer)
        .header("journal-program-transfer", &transfer)
        .json(serde_json::json!({ "digest": "a".repeat(64) }))
        .await
        .assert_status(422);
    assert!(!store.join(&version).exists());
    assert!(!store.join(format!(".{version}-{transfer}")).exists());
    assert_eq!(std::fs::read(kept.join("manifest.json")).unwrap(), b"previous");

    std::fs::remove_dir_all(folder).unwrap();
}

/// A machine that answers a signed request with this status and so many bytes.
struct Chosen(u16, usize);

struct Quiet;

impl Events for Quiet {
    async fn next(&mut self) -> Result<Option<Vec<u8>>, Lost> {
        std::future::pending().await
    }
}

impl Link for Chosen {
    type Events = Quiet;

    async fn ask(&self, request: Request, _: Vec<u8>, _: usize) -> Result<Reply, Lost> {
        let hello = serde_json::json!({ "protocol": 1, "version": "1.0.0", "running_since": 1, "system": "linux-arm",
            "docker": "on", "clock": 1, "highest_order": 0, "meeting": "", "places": 1, "memory_bytes": 1,
            "disk_bytes": 1, "update_refused": "", "first": 0 });

        Ok(match request {
            Request::Hello { .. } => Reply { status: 200, body: hello.to_string().into_bytes() },
            _ => Reply { status: self.0, body: vec![b'x'; self.1] },
        })
    }

    async fn events(&self, _: u64) -> Result<Quiet, Lost> {
        Ok(Quiet)
    }

    async fn ping(&self) -> Result<(), Lost> {
        Ok(())
    }
}

/// The addresses of a service whose one machine answers as told.
async fn answering(status: u16, bytes: usize, name: &str) -> Application {
    let trial = Trial::new();
    let key = Key::new();
    let folder = std::env::temp_dir().join(name);

    std::fs::create_dir_all(&folder).unwrap();
    std::fs::write(folder.join("to-service"), TO_SERVICE).unwrap();
    trial.tell(1, &[(MACHINE, &key)], false);

    let (arrival, pass) = trial.service.admit(&["network"], "journal.local", &[]).unwrap();
    let (near, far) = tokio::io::duplex(64 * 1024);
    let (opened, is_open) = tokio::sync::oneshot::channel();

    tokio::spawn(trial.service.clone().meet(far, arrival, pass, move |proven| async move {
        std::mem::forget(proven);
        opened.send(()).ok();

        Some(Chosen(status, bytes))
    }));
    tokio::spawn(program_side(near, key, trial.journal.digest()));
    is_open.await.unwrap();

    configure(trial.hub.clone(), Secrets::in_folder(folder)).for_testing(env!("CARGO_MANIFEST_DIR")).create()
}

#[tokio::test]
async fn the_status_of_the_machine_comes_back_inside_an_answer_of_the_service() {
    let app = answering(409, 0, "connections-said").await;

    app.put(format!("/machines/{MACHINE}/yes"))
        .header("authorization", format!("Bearer {TO_SERVICE}"))
        .json(serde_json::json!("signed"))
        .await
        .assert_status(200)
        .assert_exact_json(serde_json::json!({ "status": 409 }));
}

#[tokio::test]
async fn an_answer_of_a_machine_over_four_kilobytes_is_refused() {
    let app = answering(200, 4097, "connections-long").await;

    app.put(format!("/machines/{MACHINE}/yes"))
        .header("authorization", format!("Bearer {TO_SERVICE}"))
        .json(serde_json::json!("signed"))
        .await
        .assert_status(502);
}

#[tokio::test]
async fn a_program_the_machine_does_not_take_comes_back_with_the_reason() {
    let app = answering(422, 3, "connections-program-said").await;

    app.put(format!("/machines/{MACHINE}/program"))
        .header("authorization", format!("Bearer {TO_SERVICE}"))
        .json(serde_json::json!("signed"))
        .await
        .assert_status(200)
        .assert_exact_json(serde_json::json!({ "status": 422, "reason": "xxx" }));
}
