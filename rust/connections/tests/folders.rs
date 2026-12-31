//! The program that reads a folder comes in with the key PHP announced, and answers what PHP asks.

#![allow(clippy::unwrap_used, clippy::expect_used)]

mod common;

use std::sync::Arc;

use common::StandIn;
use connections::{Connections, Folders, Hub, Secrets, configure_with_folders, listen};
use journal_socket::tungstenite::client::IntoClientRequest;
use journal_socket::{Carrier, read_frame, write_frame};
use laravel::testing::prelude::*;
use tokio::net::{TcpListener, TcpStream};
use wire::Digest;

const TO_SERVICE: &str = "1111111111111111111111111111111111111111111111111111111111111111";
const KEY: &str = "the key of this start";

async fn dial(port: u16, key: &str) -> std::io::Result<Carrier<TcpStream>> {
    let mut request = format!("ws://127.0.0.1:{port}/folder-files").into_client_request().unwrap();

    request.headers_mut().insert("authorization", format!("Bearer {key}").parse().unwrap());

    Carrier::dial(TcpStream::connect(("127.0.0.1", port)).await.unwrap(), request).await
}

#[tokio::test]
async fn a_folder_is_asked_once_its_program_came_with_the_announced_key() {
    let secrets = std::env::temp_dir().join(format!("connections-folders-{}", std::process::id()));
    let (reports, _heard) = tokio::sync::mpsc::unbounded_channel();
    let php = StandIn(Arc::new(common::Php {
        outside: Default::default(),
        asked: 0.into(),
        reports,
        answer: Err(connections::Away).into(),
        state: None.into(),
    }));
    let folders = Arc::new(Folders::default());
    let hub = Arc::new(Hub::default());
    let listener = TcpListener::bind(("127.0.0.1", 0)).await.unwrap();
    let port = listener.local_addr().unwrap().port();

    std::fs::create_dir_all(&secrets).unwrap();
    std::fs::write(secrets.join("to-service"), TO_SERVICE).unwrap();
    tokio::spawn(listen(listener, Connections::new(hub.clone(), php), folders.clone()));

    let app = configure_with_folders(hub, Secrets::in_folder(&secrets), secrets.join("programs"), folders)
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .create();
    let bearer = format!("Bearer {TO_SERVICE}");
    let question = serde_json::json!({ "ask": "folder", "path": "" });
    let announced = serde_json::json!({ "key": Digest::of(KEY.as_bytes()).as_str() });

    app.put("/folders/atlas").json(&announced).await.assert_status(401);
    app.post("/folders/atlas/ask").json(&question).await.assert_status(401);
    app.post("/folders/atlas/ask").header("authorization", &bearer).json(&question).await.assert_status(503);
    assert!(dial(port, KEY).await.is_err(), "a key nobody announced");

    app.put("/folders/atlas").header("authorization", &bearer).json(&announced).await.assert_status(204);
    assert!(dial(port, "another key").await.is_err());

    let mut program = dial(port, KEY).await.unwrap();

    assert!(dial(port, KEY).await.is_err(), "a key opens once");

    let answering = tokio::spawn(async move {
        let asked = read_frame(&mut program, 8_192).await.unwrap().unwrap();

        write_frame(&mut program, br#"{"refused":"private"}"#).await.unwrap();
        read_frame(&mut program, 8_192).await.unwrap().unwrap();
        // A text of 2 MB of which every byte is written as six.
        write_frame(&mut program, "\\u0001".repeat(2_000_000).as_bytes()).await.unwrap();

        asked
    });

    // The door hands the folder over a moment after the program is let in.
    let answered = loop {
        let answered = app.post("/folders/atlas/ask").header("authorization", &bearer).json(&question).await;

        if answered.status() != 503 {
            break answered;
        }

        tokio::task::yield_now().await;
    };

    answered.assert_status(200).assert_see(r#"{"refused":"private"}"#);
    app.post("/folders/atlas/ask").header("authorization", &bearer).json(&question).await.assert_status(200);

    let asked: serde_json::Value = serde_json::from_slice(&answering.await.unwrap()).unwrap();

    assert_eq!(asked, question);

    std::fs::remove_dir_all(&secrets).ok();
}
