//! What a front door gets at the port of `/connect` before the service opens it.

#![allow(clippy::unwrap_used, clippy::expect_used)]

mod common;

use std::sync::Arc;
use std::sync::atomic::Ordering;

use common::Trial;
use connections::{Journal as _, listen};
use laravel::testing::MakesHttpRequests as _;
use journal_socket::Carrier;
use journal_socket::bytes::Bytes;
use journal_socket::h2::server;
use journal_socket::tungstenite::client::IntoClientRequest;
use journal_socket::tungstenite::handshake::server::Request;
use journal_socket::tungstenite::protocol::frame::Frame;
use journal_socket::tungstenite::protocol::frame::coding::{Data, OpCode};
use journal_socket::tungstenite::{Message, client};
use tokio::io::{AsyncReadExt as _, AsyncWriteExt as _};
use tokio::net::{TcpListener, TcpStream};
use tokio::time::timeout;

async fn asked(request: &str) -> String {
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let address = listener.local_addr().unwrap();
    let trial = Trial::new();
    let serving = tokio::spawn(listen(listener, trial.service.clone(), Arc::default()));
    let mut stream = TcpStream::connect(address).await.unwrap();
    let mut answer = String::new();

    stream.write_all(request.as_bytes()).await.unwrap();
    stream.read_to_string(&mut answer).await.unwrap();
    serving.abort();

    answer
}

#[tokio::test]
async fn an_upgrade_at_a_closed_door_gets_not_found() {
    let answer = asked(concat!(
        "GET /connect HTTP/1.1\r\nHost: journal\r\nJournal-Door: network\r\n",
        "Connection: Upgrade\r\nUpgrade: websocket\r\nSec-WebSocket-Version: 13\r\n",
        "Sec-WebSocket-Key: dGhlIHNhbXBsZSBub25jZQ==\r\n\r\n"
    ))
    .await;

    assert!(answer.starts_with("HTTP/1.1 404 Not Found\r\n"), "{answer}");
}

#[tokio::test]
async fn the_service_asks_for_enrollment_over_the_upgraded_socket() {
    let mut trial = Trial::new();
    trial.tell(1, &[], true);
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let address = listener.local_addr().unwrap();
    let serving = tokio::spawn(listen(listener, trial.service.clone(), Arc::default()));
    let mut upgrade = format!("ws://{address}/connect").into_client_request().unwrap();
    upgrade.headers_mut().insert("journal-door", "network".parse().unwrap());
    let socket = TcpStream::connect(address).await.unwrap();
    let carrier = Carrier::dial(socket, upgrade).await.unwrap();
    let key = common::Key::new();
    let digest = key.digest();
    let stream = common::proof_over(carrier, key, trial.journal.digest()).await.unwrap();
    let mut connection = server::handshake(stream).await.unwrap();
    let (request, mut response) = connection.accept().await.unwrap().unwrap();

    assert_eq!(request.uri().path(), "/enroll");
    assert_eq!(request.method(), http::Method::GET);

    let enroll = serde_json::json!({
        "protocol": 1, "code": common::CODE, "name": "Socket trial",
        "places": 1, "memory_bytes": 1, "disk_bytes": 1,
    });
    let headers = http::Response::new(());
    let mut body = response.send_response(headers, false).unwrap();
    body.send_data(Bytes::from(enroll.to_string()), true).unwrap();
    let driver = tokio::spawn(async move { while connection.accept().await.is_some() {} });
    let report = tokio::time::timeout(std::time::Duration::from_secs(5), trial.reports.recv()).await.unwrap().unwrap();

    assert_eq!(report.get("type").unwrap(), "enrolled");
    assert_eq!(report.get("key").unwrap(), digest.as_str());
    assert_eq!(trial.php.outside.load(Ordering::SeqCst), 0, "asked from a task without the application");

    serving.abort();
    driver.abort();
}

#[tokio::test]
async fn fragments_share_one_websocket_message_limit() {
    let maximum = 64 * 1024;
    for (length, accepted) in [(maximum, true), (maximum + 1, false)] {
        let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
        let address = listener.local_addr().unwrap();
        let sending = tokio::task::spawn_blocking(move || {
            let socket = std::net::TcpStream::connect(address).unwrap();
            let request = format!("ws://{address}/connect");
            let (mut socket, _) = client(request.as_str(), socket).unwrap();
            let first = Frame::message(vec![1; maximum / 2], OpCode::Data(Data::Binary), false);
            let last = Frame::message(vec![1; length - maximum / 2], OpCode::Data(Data::Continue), true);

            socket.send(Message::Frame(first)).unwrap();
            socket.send(Message::Frame(last)).unwrap();
        });
        let (socket, _) = listener.accept().await.unwrap();
        let mut carrier = Carrier::accept(socket, |_: &Request, upgrade| Ok(upgrade)).await.unwrap();
        let mut bytes = vec![0; length];
        let received = carrier.read_exact(&mut bytes).await;

        assert_eq!(received.is_ok(), accepted);
        assert!(bytes.iter().all(|byte| *byte == u8::from(accepted)));
        sending.await.unwrap();
    }
}

/// Answers what the service asks of a program of protocol 1 after its `/enroll`, and names each path it was asked.
async fn answer_as_a_program(
    mut connection: server::Connection<impl tokio::io::AsyncRead + tokio::io::AsyncWrite + Unpin, Bytes>,
    asked: tokio::sync::mpsc::UnboundedSender<String>,
) {
    while let Some(Ok((request, mut response))) = connection.accept().await {
        let path = request.uri().path().to_owned();
        let status = if path == "/yes" { 204 } else { 200 };
        let body = match path.as_str() {
            "/hello" => serde_json::json!({
                "protocol": 1, "version": "1.0.0", "running_since": 1, "system": "linux-arm",
                "docker": "on", "clock": 1, "highest_order": 0, "meeting": "", "places": 1,
                "memory_bytes": 1, "disk_bytes": 1, "update_refused": "", "first": 0,
            })
            .to_string(),
            _ => String::new(),
        };
        let headers = http::Response::builder().status(status).body(()).unwrap();
        let mut sending = response.send_response(headers, false).unwrap();

        sending.send_data(Bytes::from(body), true).unwrap();
        asked.send(path).unwrap();
    }
}

#[tokio::test]
async fn the_whole_way_over_a_socket_asks_php_only_from_tasks_that_carry_the_application() {
    let mut trial = Trial::new();
    trial.tell(1, &[], true);
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let address = listener.local_addr().unwrap();
    // As the application starts it, so only what the service starts itself can lose the application.
    let serving = journal_of(&trial).spawn(listen(listener, trial.service.clone(), Arc::default()));
    let mut upgrade = format!("ws://{address}/connect").into_client_request().unwrap();
    upgrade.headers_mut().insert("journal-door", "network".parse().unwrap());
    let socket = TcpStream::connect(address).await.unwrap();
    let carrier = Carrier::dial(socket, upgrade).await.unwrap();
    let key = common::Key::new();
    let stream = common::proof_over(carrier, key.clone(), trial.journal.digest()).await.unwrap();
    let mut connection = server::handshake(stream).await.unwrap();
    let (request, mut response) = connection.accept().await.unwrap().unwrap();

    assert_eq!(request.uri().path(), "/enroll");

    let enroll = serde_json::json!({
        "protocol": 1, "code": common::CODE, "name": "Whole way",
        "places": 1, "memory_bytes": 1, "disk_bytes": 1,
    });
    let mut body = response.send_response(http::Response::new(()), false).unwrap();
    body.send_data(Bytes::from(enroll.to_string()), true).unwrap();

    let (asked, mut paths) = tokio::sync::mpsc::unbounded_channel();
    let driver = tokio::spawn(answer_as_a_program(connection, asked));

    assert_eq!(next_report(&mut trial).await.get("type").unwrap(), "enrolled");

    trial.tell(2, &[(common::MACHINE, &key)], false);

    assert_eq!(next_report(&mut trial).await.get("type").unwrap(), "connected");
    assert_eq!(next_path(&mut paths).await, "/hello");

    // PHP hands the signed yes to the service over its own port.
    let folder = std::env::temp_dir().join(format!("journal-connections-whole-{}", address.port()));

    std::fs::create_dir_all(&folder).unwrap();
    std::fs::write(folder.join("to-service"), "1111\n").unwrap();
    std::fs::write(folder.join("to-journal"), "2222").unwrap();

    let app = connections::configure(trial.hub.clone(), connections::Secrets::in_folder(folder.clone()))
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .create();
    let uri = format!("/machines/{}/yes", common::MACHINE);
    let passing = app.put(&uri).header("authorization", "Bearer 1111").body(b"signed".to_vec());

    timeout(PATIENCE, passing).await.expect("the yes was never passed on").assert_status(200);
    assert_eq!(next_path(&mut paths).await, "/yes");
    assert_eq!(trial.php.outside.load(Ordering::SeqCst), 0, "asked from a task without the application");

    serving.abort();
    driver.abort();
    std::fs::remove_dir_all(folder).unwrap();
}

fn journal_of(trial: &Trial) -> common::StandIn {
    common::StandIn(trial.php.clone())
}

async fn next_report(trial: &mut Trial) -> serde_json::Value {
    timeout(PATIENCE, trial.reports.recv()).await.expect("PHP was told nothing more").unwrap()
}

async fn next_path(paths: &mut tokio::sync::mpsc::UnboundedReceiver<String>) -> String {
    timeout(PATIENCE, paths.recv()).await.expect("the machine was asked nothing more").unwrap()
}

/// How long a test waits for the next thing over the socket.
const PATIENCE: std::time::Duration = std::time::Duration::from_secs(5);
