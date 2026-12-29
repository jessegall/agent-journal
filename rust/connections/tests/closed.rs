//! What a front door gets at the port of `/connect` before the service opens it.

#![allow(clippy::unwrap_used, clippy::expect_used)]

mod common;

use common::Trial;
use connections::listen;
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

async fn asked(request: &str) -> String {
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let address = listener.local_addr().unwrap();
    let trial = Trial::new();
    let serving = tokio::spawn(listen(listener, trial.service.clone()));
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
    let serving = tokio::spawn(listen(listener, trial.service.clone()));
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
