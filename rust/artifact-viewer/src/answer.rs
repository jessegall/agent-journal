//! The head of a reply.

use std::io;
use std::time::Duration;

use tokio::io::AsyncWriteExt;
use tokio::net::UnixStream;
use tokio::time::timeout;

/// Writes the status and the length of a reply, with the seconds to wait when it gives them.
pub async fn write_head(socket: &mut UnixStream, status: &str, length: usize, retry: Option<u64>) -> io::Result<()> {
    let retry = retry.map_or_else(String::new, |seconds| format!("Retry-After: {seconds}\r\n"));
    let head = format!("HTTP/1.1 {status}\r\nConnection: close\r\nContent-Length: {length}\r\n{retry}\r\n");
    timeout(Duration::from_secs(30), socket.write_all(head.as_bytes())).await?
}
