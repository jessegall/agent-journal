//! The port the front doors pass `/connect` on to. No WebSocket is built in yet, so every door there is closed: each
//! request gets the answer of an address that does not exist.

use std::sync::Arc;
use std::time::Duration;

use tokio::io::{AsyncReadExt, AsyncWriteExt};
use tokio::net::{TcpListener, TcpStream};
use tokio::sync::Semaphore;

/// The answer to every request.
const NOT_FOUND: &[u8] = b"HTTP/1.1 404 Not Found\r\nContent-Length: 0\r\nConnection: close\r\n\r\n";

/// The most bytes of headers that are read.
const MOST_HEADER_BYTES: usize = 8 * 1024;

/// The most requests that are answered at once.
const MOST_AT_ONCE: usize = 100;

/// How long a caller has to send its headers.
const PATIENCE: Duration = Duration::from_secs(5);

/// Answers every request at this listener, until the program ends.
pub async fn answer_as_closed(listener: TcpListener) {
    let places = Arc::new(Semaphore::new(MOST_AT_ONCE));

    loop {
        let Ok(place) = places.clone().acquire_owned().await else { return };

        match listener.accept().await {
            Ok((stream, _)) => {
                tokio::spawn(async move {
                    tokio::time::timeout(PATIENCE, answer(stream)).await.ok();
                    drop(place);
                });
            }
            // Such as too many open files, which passes.
            Err(_) => tokio::time::sleep(Duration::from_millis(100)).await,
        }
    }
}

/// Reads the headers before it answers, as closing on unread bytes would lose the answer.
async fn answer(mut stream: TcpStream) -> std::io::Result<()> {
    let mut headers = Vec::new();
    let mut part = [0; 1024];

    while headers.len() < MOST_HEADER_BYTES && !headers.windows(4).any(|end| end == b"\r\n\r\n") {
        let read = stream.read(&mut part).await?;

        if read == 0 {
            break;
        }

        headers.extend_from_slice(part.get(..read).unwrap_or_default());
    }

    stream.write_all(NOT_FOUND).await?;
    stream.shutdown().await
}
