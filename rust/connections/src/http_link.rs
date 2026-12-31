//! The journal initiates HTTP/2 requests on a connection proved by the machine.

use http::{Method, Request as HttpRequest};
use journal_socket::bytes::Bytes;
use journal_socket::h2::{Ping, PingPong, RecvStream, client};
use journal_socket::{CONNECTION_BYTES, HEADER_BYTES, RESETS, STREAM_BYTES, STREAMS, read_body, send_body};
use tokio::io::{AsyncRead, AsyncWrite};
use tokio::sync::Mutex;
use tokio::task::AbortHandle;
use wire::{MOST_EVENT_BYTES, Request};

use crate::{Events, Link, Lost, Reply};

pub(crate) struct HttpLink {
    requests: client::SendRequest<Bytes>,
    ping: Mutex<PingPong>,
    driver: AbortHandle,
}

impl HttpLink {
    pub(crate) async fn open<S: AsyncRead + AsyncWrite + Unpin + Send + 'static>(stream: S) -> Option<Self> {
        let (requests, mut connection) = client::Builder::new()
            .enable_push(false)
            .initial_window_size(STREAM_BYTES)
            .initial_connection_window_size(CONNECTION_BYTES)
            .initial_max_send_streams(STREAMS as usize)
            .max_header_list_size(HEADER_BYTES)
            .max_send_buffer_size(STREAM_BYTES as usize)
            .max_concurrent_reset_streams(RESETS)
            .max_pending_accept_reset_streams(RESETS)
            .max_local_error_reset_streams(Some(RESETS))
            .handshake(stream)
            .await
            .ok()?;
        let ping = Mutex::new(connection.ping_pong()?);
        let driver = tokio::spawn(connection).abort_handle();

        Some(Self { requests, ping, driver })
    }

    async fn request(&self, request: Request, body: Vec<u8>) -> Result<http::Response<RecvStream>, Lost> {
        let (method, target) = match request {
            Request::Enroll => (Method::GET, "/enroll".to_owned()),
            Request::Hello { connection, protocol: None } => (Method::GET, format!("/hello?connection={connection}")),
            Request::Hello { connection, protocol: Some(protocol) } => {
                (Method::GET, format!("/hello?connection={connection}&protocol={protocol}"))
            }
            Request::Events { from } => (Method::GET, format!("/events?from={from}")),
            Request::Yes => (Method::PUT, "/yes".to_owned()),
            Request::Program => (Method::PUT, "/program".to_owned()),
        };
        let request =
            HttpRequest::builder().method(method).uri(format!("https://machine{target}")).body(()).map_err(|_| Lost)?;
        let mut ready = self.requests.clone().ready().await.map_err(|_| Lost)?;
        let (reply, mut outgoing) = ready.send_request(request, body.is_empty()).map_err(|_| Lost)?;

        if !body.is_empty() {
            send_body(&mut outgoing, body.into(), true).await.ok_or(Lost)?;
        }

        reply.await.map_err(|_| Lost)
    }
}

impl Drop for HttpLink {
    fn drop(&mut self) {
        self.driver.abort();
    }
}

impl Link for HttpLink {
    type Events = HttpEvents;

    async fn ask(&self, request: Request, body: Vec<u8>, most: usize) -> Result<Reply, Lost> {
        let reply = self.request(request, body).await?;
        let status = reply.status().as_u16();
        let body = read_body(reply.into_body(), most).await.map_err(|_| Lost)?;

        Ok(Reply { status, body })
    }

    async fn events(&self, from: u64) -> Result<HttpEvents, Lost> {
        let reply = self.request(Request::Events { from }, Vec::new()).await?;

        if !reply.status().is_success() {
            return Err(Lost);
        }

        Ok(HttpEvents { stream: reply.into_body(), chunk: Bytes::new(), line: Vec::new() })
    }

    async fn ping(&self) -> Result<(), Lost> {
        self.ping.lock().await.ping(Ping::opaque()).await.map_err(|_| Lost)?;

        Ok(())
    }
}

pub(crate) struct HttpEvents {
    stream: RecvStream,
    chunk: Bytes,
    line: Vec<u8>,
}

impl Events for HttpEvents {
    async fn next(&mut self) -> Result<Option<Vec<u8>>, Lost> {
        loop {
            let newline = self.chunk.iter().position(|byte| *byte == b'\n');
            let length = newline.unwrap_or(self.chunk.len());

            if length > MOST_EVENT_BYTES.saturating_sub(self.line.len()) {
                return Err(Lost);
            }

            self.line.extend_from_slice(&self.chunk.split_to(length));
            let consumed = length + usize::from(newline.is_some());
            self.stream.flow_control().release_capacity(consumed).map_err(|_| Lost)?;

            if newline.is_some() {
                drop(self.chunk.split_to(1));

                return Ok(Some(std::mem::take(&mut self.line)));
            }

            let Some(chunk) = self.stream.data().await else {
                return if self.line.is_empty() { Ok(None) } else { Err(Lost) };
            };
            self.chunk = chunk.map_err(|_| Lost)?;
        }
    }
}
