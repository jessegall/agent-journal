//! The mode that only reads one folder, over a journal that stands in.

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

use std::fs;
use std::path::PathBuf;
use std::process::Stdio;
use std::time::Duration;

use journal_machine::FolderFiles;
use journal_socket::tungstenite::handshake::server::{Request, Response};
use journal_socket::{Carrier, read_frame, write_frame};
use tokio::io::AsyncWriteExt;
use tokio::net::TcpListener;
use tokio::process::Command;
use tokio::time::timeout;

fn folder(name: &str) -> PathBuf {
    let folder = std::env::temp_dir().canonicalize().unwrap().join(format!("files-mode-{name}-{}", std::process::id()));

    fs::create_dir_all(&folder).unwrap();
    fs::write(folder.join("a.txt"), "words").unwrap();
    fs::write(folder.join(".env"), "KEY=1").unwrap();

    folder
}

fn files<'a>(journal: &'a str, folder: &'a PathBuf) -> FolderFiles<'a> {
    FolderFiles { journal, folder, key: "one start", pin: None, private_names: Vec::new() }
}

#[tokio::test]
async fn it_answers_about_its_folder_and_ends_once_nobody_asks() {
    let folder = folder("answers");
    let listener = TcpListener::bind(("127.0.0.1", 0)).await.unwrap();
    let journal = format!("http://localhost:{}", listener.local_addr().unwrap().port());

    let asking = tokio::spawn(async move {
        let (stream, _) = listener.accept().await.unwrap();
        let mut key = String::new();
        let mut stream = Carrier::accept(stream, |request: &Request, response: Response| {
            key = format!("{} {}", request.uri(), request.headers()["authorization"].to_str().unwrap());

            Ok(response)
        })
        .await
        .unwrap();
        let mut answers = Vec::new();

        for path in ["a.txt", ".env", "../a.txt"] {
            let question = format!(r#"{{"ask":"file","path":"{path}"}}"#);

            write_frame(&mut stream, question.as_bytes()).await.unwrap();
            answers.push(String::from_utf8(read_frame(&mut stream, 4_096).await.unwrap().unwrap()).unwrap());
        }

        let ended = read_frame(&mut stream, 4_096).await;

        (key, answers, matches!(ended, Ok(None) | Err(_)))
    });

    files(&journal, &folder).serve(Duration::from_millis(300)).await.unwrap();

    let (key, answers, has_ended) = asking.await.unwrap();

    assert_eq!(key, "/folder-files Bearer one start");
    assert!(answers.first().unwrap().contains("words"));
    assert_eq!(
        answers.get(1..),
        Some(&[r#"{"refused":"private"}"#.to_owned(), r#"{"refused":"malformed"}"#.to_owned()][..])
    );
    assert!(has_ended);

    fs::remove_dir_all(&folder).unwrap();
}

#[tokio::test]
async fn it_sends_its_key_to_no_other_machine_without_encryption() {
    let folder = folder("plain");

    assert!(files("http://journal.example", &folder).serve(Duration::from_millis(10)).await.is_err());
    assert!(files("ftp://localhost", &folder).serve(Duration::from_millis(10)).await.is_err());

    fs::remove_dir_all(&folder).unwrap();
}

#[tokio::test]
async fn the_program_itself_takes_its_key_from_the_input_and_answers() {
    let folder = folder("program");
    let listener = TcpListener::bind(("127.0.0.1", 0)).await.unwrap();
    let journal = format!("http://localhost:{}", listener.local_addr().unwrap().port());
    let mut program = Command::new(env!("CARGO_BIN_EXE_journal-machine"))
        .args(["files", &journal])
        .arg(&folder)
        .stdin(Stdio::piped())
        .kill_on_drop(true)
        .spawn()
        .unwrap();

    program.stdin.take().unwrap().write_all(b"one start\n").await.unwrap();

    let (stream, _) = timeout(Duration::from_secs(10), listener.accept()).await.unwrap().unwrap();
    let mut key = String::new();
    let mut stream = Carrier::accept(stream, |request: &Request, response: Response| {
        key = request.headers()["authorization"].to_str().unwrap().to_owned();

        Ok(response)
    })
    .await
    .unwrap();

    write_frame(&mut stream, br#"{"ask":"file","path":"a.txt"}"#).await.unwrap();

    let answer = String::from_utf8(read_frame(&mut stream, 4_096).await.unwrap().unwrap()).unwrap();

    drop(stream);

    assert_eq!(key, "Bearer one start");
    assert!(answer.contains("words"));
    assert!(timeout(Duration::from_secs(10), program.wait()).await.is_ok());

    fs::remove_dir_all(&folder).unwrap();
}
