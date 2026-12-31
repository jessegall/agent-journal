//! Questions over a socket, and the end once nobody asks.

#![allow(clippy::unwrap_used)]

use std::fs;
use std::io::{Read, Write};
use std::os::unix::net::{UnixListener, UnixStream};
use std::path::Path;
use std::sync::Arc;
use std::time::Duration;

use files::{Project, serve};

fn asked(socket: &Path, request: &str) -> String {
    let mut stream = UnixStream::connect(socket).unwrap();
    let mut reply = String::new();

    stream.write_all(request.as_bytes()).unwrap();
    stream.shutdown(std::net::Shutdown::Write).unwrap();
    stream.read_to_string(&mut reply).unwrap();

    reply
}

fn post(question: &str) -> String {
    format!("POST /ask HTTP/1.1\r\nHost: files\r\ncontent-length: {}\r\n\r\n{question}", question.len())
}

#[test]
fn it_answers_each_question_and_ends_once_nobody_asks() {
    let folder = std::env::temp_dir().canonicalize().unwrap().join(format!("serving-{}", std::process::id()));
    let socket = folder.join("s");

    fs::create_dir_all(folder.join("project")).unwrap();
    fs::write(folder.join("project/a.txt"), "words").unwrap();

    let project = Arc::new(Project::open(&folder.join("project"), Vec::new()).unwrap());
    let listener = UnixListener::bind(&socket).unwrap();
    let served = std::thread::spawn(move || serve(&listener, &project, Duration::from_millis(300)));

    assert!(asked(&socket, &post(r#"{"ask":"file","path":"a.txt"}"#)).ends_with(r#""text":"words"}}"#));
    assert!(asked(&socket, &post(r#"{"ask":"file","path":"../a.txt"}"#)).ends_with(r#"{"refused":"malformed"}"#));

    for request in ["GET / HTTP/1.1\r\n\r\n", "POST /ask HTTP/1.1\r\ncontent-length: 99999\r\n\r\n", "words"] {
        assert!(!asked(&socket, request).contains("200 OK"), "{request}");
    }

    assert!(asked(&socket, &post(r#"{"ask":"folder","path":""}"#)).contains("a.txt"));
    assert!(served.join().unwrap().is_ok());

    fs::remove_dir_all(&folder).unwrap();
}
