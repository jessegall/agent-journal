//! The program as it runs, against a small server in the place of PHP.

#![allow(clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

mod common;

use std::time::Duration;

use common::{Key, state};
use connections::{Answered, HttpJournal, Journal, Report, Secrets, configure, configure_with_programs, program};
use laravel::testing::MakesHttpRequests as _;
use tokio::io::{AsyncReadExt as _, AsyncWriteExt as _};
use tokio::net::TcpListener;
use tokio::sync::mpsc;

/// Long enough for a request that is made, however busy the machine is.
const PATIENCE: Duration = Duration::from_secs(30);

/// Answers each request with the state of a journal, and tells its first line.
async fn small_php() -> (String, mpsc::UnboundedReceiver<String>) {
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let address = format!("http://{}", listener.local_addr().unwrap());
    let (told, asked) = mpsc::unbounded_channel();
    let body = state(1, &Key::new(), &[], false).to_string();

    tokio::spawn(async move {
        while let Ok((mut stream, _)) = listener.accept().await {
            let mut request = vec![0; 16 * 1024];
            let read = stream.read(&mut request).await.unwrap();
            let line = String::from_utf8_lossy(&request[..read]).lines().next().unwrap_or_default().to_owned();
            let answer = format!(
                "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\nConnection: close\r\nContent-Length: {}\r\n\r\n{body}",
                body.len()
            );

            stream.write_all(answer.as_bytes()).await.unwrap();
            told.send(line).unwrap();
        }
    });

    (address, asked)
}

fn secrets(name: &str) -> Secrets {
    let folder = std::env::temp_dir().join(name);

    std::fs::create_dir_all(&folder).unwrap();
    std::fs::write(folder.join("to-journal"), "secret").unwrap();

    Secrets::in_folder(folder)
}

#[tokio::test]
async fn the_program_that_serves_asks_php_for_its_state() {
    let (address, mut asked) = small_php().await;
    let app = program(address, secrets("connections-serves"), None).for_testing(env!("CARGO_MANIFEST_DIR")).create();

    app.get("/up").await;

    let line = tokio::time::timeout(PATIENCE, asked.recv()).await.expect("PHP was not asked").unwrap();

    assert!(line.starts_with("GET /machines/service/state "), "{line}");
}

#[tokio::test]
async fn a_command_such_as_the_one_for_the_health_asks_php_nothing() {
    let (address, mut asked) = small_php().await;
    let app =
        program(address, secrets("connections-command"), Some("up")).for_testing(env!("CARGO_MANIFEST_DIR")).create();

    app.get("/up").await;

    assert!(tokio::time::timeout(Duration::from_millis(500), asked.recv()).await.is_err());
}

#[tokio::test]
async fn a_report_from_a_task_of_the_real_journal_reaches_php() {
    let (address, mut asked) = small_php().await;
    let secrets = secrets("connections-reports");
    let journal = HttpJournal::new(address, secrets.clone());
    let app = configure(std::sync::Arc::default(), secrets)
        .booted(|_| async move {
            let asking = journal.clone();

            journal.spawn(async move {
                asking.report(&Report::Alive, 1).await.ok();
            });
        })
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .create();

    app.get("/up").await;

    let line = tokio::time::timeout(PATIENCE, asked.recv()).await.expect("PHP was not told").unwrap();

    assert!(line.starts_with("POST /machines/service/reports "), "{line}");
}

#[tokio::test]
async fn a_report_the_journal_does_not_take_is_told_apart_from_a_journal_that_is_away() {
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let address = format!("http://{}", listener.local_addr().unwrap());

    tokio::spawn(async move {
        while let Ok((mut stream, _)) = listener.accept().await {
            let mut request = vec![0; 16 * 1024];
            let _read = stream.read(&mut request).await.unwrap();
            let answer = "HTTP/1.1 422 Unprocessable Content\r\nConnection: close\r\nContent-Length: 0\r\n\r\n";

            stream.write_all(answer.as_bytes()).await.unwrap();
        }
    });

    let secrets = secrets("connections-refused");
    let journal = HttpJournal::new(address, secrets.clone());
    let (told, mut answered) = mpsc::unbounded_channel();
    let app = configure(std::sync::Arc::default(), secrets)
        .booted(|_| async move {
            let asking = journal.clone();

            journal.spawn(async move {
                told.send(asking.report(&Report::Alive, 1).await).ok();
            });
        })
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .create();

    app.get("/up").await;

    let answer = tokio::time::timeout(PATIENCE, answered.recv()).await.expect("PHP was not told").unwrap();

    assert!(matches!(answer, Ok(Answered::Refused)));
}

#[tokio::test]
async fn only_a_file_of_the_program_version_the_service_was_built_for_is_taken() {
    let folder = std::env::temp_dir().join(format!("connections-newer-{}", std::process::id()));
    let secret = "1".repeat(64);
    std::fs::create_dir_all(&folder).unwrap();
    std::fs::write(folder.join("to-service"), &secret).unwrap();
    let app = configure_with_programs(std::sync::Arc::default(), Secrets::in_folder(&folder), folder.join("programs"))
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .create();
    let journal: serde_json::Value =
        serde_json::from_str(include_str!("../../../resources/machines/program.json")).unwrap();
    let built = journal["version"].as_str().unwrap();

    for (version, status) in [(built, 204), ("999.0.0", 422)] {
        app.put(format!("/programs/{version}/manifest.json"))
            .header("authorization", format!("Bearer {secret}"))
            .header("journal-program-transfer", "a".repeat(64))
            .json("manifest")
            .await
            .assert_status(status);
    }

    std::fs::remove_dir_all(&folder).ok();
}
