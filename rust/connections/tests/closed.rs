//! What a front door gets at the port of `/connect` while no WebSocket is built in.

#![allow(clippy::unwrap_used, clippy::expect_used)]

use connections::answer_as_closed;
use tokio::io::{AsyncReadExt as _, AsyncWriteExt as _};
use tokio::net::{TcpListener, TcpStream};

async fn asked(request: &str) -> String {
    let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
    let address = listener.local_addr().unwrap();
    let serving = tokio::spawn(answer_as_closed(listener));
    let mut stream = TcpStream::connect(address).await.unwrap();
    let mut answer = String::new();

    stream.write_all(request.as_bytes()).await.unwrap();
    stream.read_to_string(&mut answer).await.unwrap();
    serving.abort();

    answer
}

#[tokio::test]
async fn an_upgrade_to_a_websocket_is_answered_as_an_address_that_does_not_exist() {
    let answer = asked("GET /connect HTTP/1.1\r\nHost: journal\r\nUpgrade: websocket\r\n\r\n").await;

    assert!(answer.starts_with("HTTP/1.1 404 Not Found\r\n"), "{answer}");
    assert!(answer.contains("Content-Length: 0\r\n"), "{answer}");
}
