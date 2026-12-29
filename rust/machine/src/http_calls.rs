//! Accepts a bounded set of HTTP/2 requests and hands them to the machine's keeper.

use std::future::poll_fn;
use std::sync::Arc;
use std::time::Duration;

use http::{Request, Response};
use journal_socket::bytes::Bytes;
use journal_socket::h2::server::{self, Connection, SendResponse};
use journal_socket::h2::{Reason, RecvStream, SendStream};
use journal_socket::{BodyError, CONNECTION_BYTES, HEADER_BYTES, RESETS, STREAM_BYTES, STREAMS, read_body, send_body};
use tokio::io::{AsyncRead, AsyncWrite};
use tokio::sync::{Semaphore, mpsc, oneshot, watch};
use tokio::task::{JoinHandle, JoinSet};
use wire::MOST_EVENT_BYTES;

use crate::{Answer, Call, Calls, most_body_bytes};

const CLOSE_PATIENCE: Duration = Duration::from_secs(2);

/// The pending calls of an authenticated HTTP/2 connection.
pub struct HttpCalls {
    calls: mpsc::Receiver<Call>,
    close: Option<oneshot::Sender<()>>,
    driver: JoinHandle<()>,
}

impl HttpCalls {
    pub(crate) async fn open<S: AsyncRead + AsyncWrite + Unpin + Send + 'static>(stream: S) -> Option<Self> {
        let connection = server::Builder::new()
            .initial_window_size(STREAM_BYTES)
            .initial_connection_window_size(CONNECTION_BYTES)
            .max_concurrent_streams(STREAMS)
            .max_header_list_size(HEADER_BYTES)
            .max_send_buffer_size(STREAM_BYTES as usize)
            .max_concurrent_reset_streams(RESETS)
            .max_pending_accept_reset_streams(RESETS)
            .max_local_error_reset_streams(Some(RESETS))
            .handshake(stream)
            .await
            .ok()?;
        let (send, calls) = mpsc::channel(8);
        let (close, closing) = oneshot::channel();
        let driver = tokio::spawn(drive(connection, send, closing));

        Some(Self { calls, close: Some(close), driver })
    }
}

impl Calls for HttpCalls {
    async fn next(&mut self) -> Option<Call> {
        self.calls.recv().await
    }

    async fn close(&mut self) {
        self.calls.close();

        if let Some(close) = self.close.take() {
            close.send(()).ok();

            if tokio::time::timeout(CLOSE_PATIENCE, &mut self.driver).await.is_err() {
                self.driver.abort();
            }
        }
    }
}

impl Drop for HttpCalls {
    fn drop(&mut self) {
        self.driver.abort();
    }
}

async fn drive<S: AsyncRead + AsyncWrite + Unpin>(
    mut connection: Connection<S, Bytes>,
    calls: mpsc::Sender<Call>,
    mut closing: oneshot::Receiver<()>,
) {
    let mut active = JoinSet::new();
    let (end_events, end) = watch::channel(());
    let large_body = Arc::new(Semaphore::new(1));
    let mut draining = false;

    loop {
        tokio::select! {
            biased;
            _ = &mut closing, if !draining => {
                draining = true;
                end_events.send_replace(());
                connection.graceful_shutdown();
            }
            _ = active.join_next(), if !active.is_empty() => {}
            request = connection.accept() => match request {
                Some(Ok((request, response))) if !draining && active.len() < STREAMS as usize => {
                    active.spawn(answer(request, response, calls.clone(), end.clone(), large_body.clone()));
                }
                Some(Ok((_, mut response))) => response.send_reset(Reason::REFUSED_STREAM),
                Some(Err(_)) | None => return,
            }
        }
    }
}

async fn answer(
    request: Request<RecvStream>,
    mut response: SendResponse<Bytes>,
    calls: mpsc::Sender<Call>,
    end_events: watch::Receiver<()>,
    large_body: Arc<Semaphore>,
) {
    let (parts, stream) = request.into_parts();
    let method = parts.method.as_str().to_owned();
    let target = parts.uri.path_and_query().map_or_else(String::new, |target| target.as_str().to_owned());
    let limit = most_body_bytes(&method, &target);
    let _place = if limit > STREAM_BYTES as usize {
        match large_body.try_acquire_owned() {
            Ok(place) => Some(place),
            Err(_) => {
                headers(&mut response, 503, true);

                return;
            }
        }
    } else {
        None
    };
    let bytes = match read_body(stream, limit).await {
        Ok(bytes) => bytes,
        Err(BodyError::TooLarge) => {
            headers(&mut response, 413, true);

            return;
        }
        Err(BodyError::Closed) => return,
    };
    let (reply, answered) = oneshot::channel();
    let call = Call { method, target, body: bytes, reply };
    let take = async {
        calls.send(call).await.ok()?;
        answered.await.ok()
    };
    let answer = tokio::select! {
        reply = take => reply,
        _ = poll_fn(|context| response.poll_reset(context)) => return,
    };

    match answer {
        Some(Answer::Whole { status, body }) => {
            let ends = body.is_empty();

            if let Some(mut stream) = headers(&mut response, status, ends)
                && !ends
            {
                send_body(&mut stream, body.into(), true).await;
            }
        }
        Some(Answer::Lines(lines)) => {
            if let Some(mut stream) = headers(&mut response, 200, false) {
                tokio::select! {
                    () = events(&mut stream, lines) => {}
                    _ = ending(end_events) => {
                        stream.send_data(Bytes::new(), true).ok();
                    }
                }
            }
        }
        None => response.send_reset(Reason::CANCEL),
    }
}

fn headers(response: &mut SendResponse<Bytes>, status: u16, ends: bool) -> Option<SendStream<Bytes>> {
    let headers = Response::builder().status(status).body(()).ok()?;

    response.send_response(headers, ends).ok()
}

async fn events(stream: &mut SendStream<Bytes>, mut lines: watch::Receiver<Vec<u8>>) {
    loop {
        let mut line = lines.borrow_and_update().clone();

        if line.len() > MOST_EVENT_BYTES {
            stream.send_reset(Reason::INTERNAL_ERROR);

            return;
        }

        line.push(b'\n');

        if send_body(stream, line.into(), false).await.is_none() {
            return;
        }

        tokio::select! {
            changed = lines.changed() => {
                if changed.is_err() {
                    stream.send_data(Bytes::new(), true).ok();

                    return;
                }
            }
            _ = poll_fn(|context| stream.poll_reset(context)) => return,
        }
    }
}

async fn ending(mut end: watch::Receiver<()>) {
    end.changed().await.ok();
}

#[cfg(test)]
mod tests {
    #![allow(clippy::unwrap_used)]

    use std::task::Poll;

    use journal_socket::h2::client;
    use tokio::net::{TcpListener, TcpStream};

    use super::*;

    async fn pair() -> (HttpCalls, client::SendRequest<Bytes>, JoinHandle<Result<(), journal_socket::h2::Error>>) {
        let listener = TcpListener::bind("127.0.0.1:0").await.unwrap();
        let address = listener.local_addr().unwrap();
        let machine = tokio::spawn(async move {
            let (socket, _) = listener.accept().await.unwrap();
            HttpCalls::open(socket).await.unwrap()
        });
        let socket = TcpStream::connect(address).await.unwrap();
        let (requests, connection) = client::handshake(socket).await.unwrap();
        let driver = tokio::spawn(connection);

        (machine.await.unwrap(), requests, driver)
    }

    #[tokio::test]
    async fn oversized_headers_and_bodies_never_reach_the_keeper() {
        let (mut calls, requests, _) = pair().await;
        let mut requests = requests.ready().await.unwrap();
        let oversized = "a".repeat(HEADER_BYTES as usize);
        let request = Request::builder().uri("https://machine/enroll").header("long", oversized).body(()).unwrap();
        let (reply, _) = requests.send_request(request, true).unwrap();

        assert_eq!(reply.await.unwrap().status(), 431);

        let request = Request::builder().uri("https://machine/enroll").body(()).unwrap();
        let (reply, mut stream) = requests.send_request(request, false).unwrap();
        stream.send_data(Bytes::from_static(b"unexpected"), true).unwrap();
        assert_eq!(reply.await.unwrap().status(), 413);
        assert!(poll_fn(|context| Poll::Ready(std::pin::pin!(calls.next()).as_mut().poll(context).is_pending())).await);
    }

    #[tokio::test]
    async fn a_full_connection_waits_for_a_stream_and_closes_with_goaway() {
        let (mut calls, mut requests, driver) = pair().await;
        let mut open = Vec::new();

        for _ in 0..STREAMS {
            requests = requests.ready().await.unwrap();
            let request = Request::builder().uri("https://machine/events?from=1").body(()).unwrap();
            let (reply, _) = requests.send_request(request, true).unwrap();
            let call = calls.next().await.unwrap();
            let (latest, _) = watch::channel(b"room".to_vec());
            call.reply.send(Answer::Lines(latest.subscribe())).unwrap();
            open.push((reply.await.unwrap(), latest));
        }

        assert_eq!(requests.current_max_send_streams(), STREAMS as usize);
        let request = Request::builder().uri("https://machine/enroll").body(()).unwrap();
        let (overflow, _) = requests.send_request(request, true).unwrap();
        let waiting = poll_fn(|context| Poll::Ready(requests.poll_ready(context).is_pending())).await;
        assert!(waiting);
        let (last, latest) = open.pop().unwrap();
        drop(latest);
        let mut body = last.into_body();

        assert_eq!(body.data().await.unwrap().unwrap(), b"room\n"[..]);
        assert!(body.data().await.unwrap().unwrap().is_empty());
        assert!(body.data().await.is_none());

        let accepted = tokio::time::timeout(Duration::from_secs(5), calls.next()).await.unwrap().unwrap();
        accepted.reply.send(Answer::empty(204)).unwrap();
        assert_eq!(overflow.await.unwrap().status(), 204);

        calls.close().await;
        driver.await.unwrap().unwrap();
        drop(open);
    }
}
