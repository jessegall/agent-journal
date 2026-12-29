use std::future::poll_fn;
use std::io::{self, Read, Write};
use std::pin::Pin;
use std::task::{Context, Poll, Waker, ready};

use bytes::Bytes;
use tokio::io::{AsyncRead, AsyncWrite, ReadBuf};
use tungstenite::client::client_with_config;
use tungstenite::handshake::client::{ClientHandshake, Request};
use tungstenite::handshake::server::Callback;
use tungstenite::handshake::server::ServerHandshake;
use tungstenite::handshake::{HandshakeRole, MidHandshake};
use tungstenite::protocol::WebSocketConfig;
use tungstenite::{Error, HandshakeError, Message, WebSocket};

const MESSAGE_BYTES: usize = 64 * 1024;
const PART_BYTES: usize = 16 * 1024;

/// An ordered byte stream over binary WebSocket messages.
pub struct Carrier<S> {
    socket: WebSocket<PollStream<S>>,
    received: Bytes,
    closing: bool,
}

impl<S: AsyncRead + AsyncWrite + Unpin> Carrier<S> {
    /// Opens a WebSocket on a stream that is already connected.
    pub async fn dial(stream: S, request: Request) -> io::Result<Self> {
        let mut stream = Some(stream);
        let mut request = Some(request);
        let mut handshake: Option<MidHandshake<ClientHandshake<PollStream<S>>>> = None;
        let (socket, _) = poll_fn(|context| {
            let result = match handshake.take() {
                Some(mut pending) => {
                    resume(&mut pending, context);
                    pending.handshake()
                }
                None => {
                    let stream = stream.take().ok_or_else(closed)?;
                    let request = request.take().ok_or_else(closed)?;

                    client_with_config(request, PollStream::new(stream, context), Some(config()))
                }
            };

            handshaken(result, &mut handshake)
        })
        .await?;

        Ok(Self::new(socket))
    }

    /// Accepts an upgrade after the callback authorizes its headers and address.
    pub async fn accept<C: Callback + Unpin>(stream: S, callback: C) -> io::Result<Self> {
        let mut stream = Some(stream);
        let mut callback = Some(callback);
        let mut handshake: Option<MidHandshake<ServerHandshake<PollStream<S>, C>>> = None;
        let socket = poll_fn(|context| {
            let result = match handshake.take() {
                Some(mut pending) => {
                    resume(&mut pending, context);
                    pending.handshake()
                }
                None => {
                    let stream = stream.take().ok_or_else(closed)?;
                    let callback = callback.take().ok_or_else(closed)?;

                    tungstenite::accept_hdr_with_config(PollStream::new(stream, context), callback, Some(config()))
                }
            };

            handshaken(result, &mut handshake)
        })
        .await?;

        Ok(Self::new(socket))
    }

    fn new(mut socket: WebSocket<PollStream<S>>) -> Self {
        socket.get_mut().left = None;

        Self { socket, received: Bytes::new(), closing: false }
    }

    fn flush(&mut self, context: &Context<'_>) -> Poll<io::Result<()>> {
        self.socket.get_mut().waker.clone_from(context.waker());
        websocket_poll(self.socket.flush())
    }
}

impl<S: AsyncRead + AsyncWrite + Unpin> AsyncRead for Carrier<S> {
    fn poll_read(
        mut self: Pin<&mut Self>,
        context: &mut Context<'_>,
        output: &mut ReadBuf<'_>,
    ) -> Poll<io::Result<()>> {
        if output.remaining() == 0 {
            return Poll::Ready(Ok(()));
        }

        for _ in 0..16 {
            if !self.received.is_empty() {
                let count = output.remaining().min(self.received.len());
                let part = self.received.split_to(count);
                output.put_slice(&part);

                return Poll::Ready(Ok(()));
            }

            if let Poll::Ready(result) = self.flush(context) {
                match result {
                    Ok(()) => {}
                    Err(error) if error.kind() == io::ErrorKind::BrokenPipe => return Poll::Ready(Ok(())),
                    Err(error) => return Poll::Ready(Err(error)),
                }
            }

            match ready!(websocket_poll(self.socket.read())) {
                Ok(Message::Binary(bytes)) => self.received = bytes,
                Ok(Message::Ping(_) | Message::Pong(_)) => {}
                Ok(Message::Close(_)) => return self.poll_shutdown(context),
                Ok(_) => return Poll::Ready(Err(io::Error::from(io::ErrorKind::InvalidData))),
                Err(error) if error.kind() == io::ErrorKind::BrokenPipe => return Poll::Ready(Ok(())),
                Err(error) => return Poll::Ready(Err(error)),
            }
        }

        context.waker().wake_by_ref();

        Poll::Pending
    }
}

impl<S: AsyncRead + AsyncWrite + Unpin> AsyncWrite for Carrier<S> {
    fn poll_write(mut self: Pin<&mut Self>, context: &mut Context<'_>, data: &[u8]) -> Poll<io::Result<usize>> {
        if data.is_empty() {
            return Poll::Ready(Ok(0));
        }

        ready!(self.flush(context))?;

        let sent = data.len().min(PART_BYTES);
        let part = data.get(..sent).ok_or_else(closed)?;

        match self.socket.write(Message::Binary(Bytes::copy_from_slice(part))) {
            // Tungstenite retains the frame when the underlying write would block.
            Ok(()) => Poll::Ready(Ok(sent)),
            Err(Error::Io(error)) if error.kind() == io::ErrorKind::WouldBlock => Poll::Ready(Ok(sent)),
            Err(error) => Poll::Ready(Err(as_io(error))),
        }
    }

    fn poll_flush(mut self: Pin<&mut Self>, context: &mut Context<'_>) -> Poll<io::Result<()>> {
        self.flush(context)
    }

    fn poll_shutdown(mut self: Pin<&mut Self>, context: &mut Context<'_>) -> Poll<io::Result<()>> {
        self.socket.get_mut().waker.clone_from(context.waker());

        let result = if self.closing {
            self.socket.flush()
        } else {
            self.closing = true;
            self.socket.close(None)
        };

        match ready!(websocket_poll(result)) {
            Ok(()) => {}
            Err(error) if error.kind() == io::ErrorKind::BrokenPipe => {}
            Err(error) => return Poll::Ready(Err(error)),
        }

        Pin::new(&mut self.socket.get_mut().stream).poll_shutdown(context)
    }
}

fn config() -> WebSocketConfig {
    WebSocketConfig::default()
        .read_buffer_size(4096)
        .write_buffer_size(0)
        .max_write_buffer_size(MESSAGE_BYTES + 1024)
        .max_frame_size(Some(MESSAGE_BYTES))
        .max_message_size(Some(MESSAGE_BYTES))
}

fn closed() -> io::Error {
    io::Error::from(io::ErrorKind::BrokenPipe)
}

fn as_io(error: Error) -> io::Error {
    match error {
        Error::Io(error) => error,
        Error::ConnectionClosed | Error::AlreadyClosed => closed(),
        error => io::Error::other(error.to_string()),
    }
}

fn websocket_poll<T>(result: Result<T, Error>) -> Poll<io::Result<T>> {
    match result {
        Err(Error::Io(error)) if error.kind() == io::ErrorKind::WouldBlock => Poll::Pending,
        result => Poll::Ready(result.map_err(as_io)),
    }
}

fn resume<S, H: HandshakeRole<InternalStream = PollStream<S>>>(pending: &mut MidHandshake<H>, context: &Context<'_>) {
    pending.get_mut().get_mut().waker.clone_from(context.waker());
}

fn handshaken<H: HandshakeRole>(
    result: Result<H::FinalResult, HandshakeError<H>>,
    handshake: &mut Option<MidHandshake<H>>,
) -> Poll<io::Result<H::FinalResult>> {
    match result {
        Ok(result) => Poll::Ready(Ok(result)),
        Err(HandshakeError::Interrupted(pending)) => {
            *handshake = Some(pending);

            Poll::Pending
        }
        Err(HandshakeError::Failure(error)) => Poll::Ready(Err(as_io(error))),
    }
}

/// Presents an async stream to tungstenite for the duration of a poll.
struct PollStream<S> {
    stream: S,
    waker: Waker,
    left: Option<usize>,
}

impl<S> PollStream<S> {
    fn new(stream: S, context: &Context<'_>) -> Self {
        Self { stream, waker: context.waker().clone(), left: Some(super::HEADER_BYTES as usize) }
    }
}

impl<S: AsyncRead + Unpin> Read for PollStream<S> {
    fn read(&mut self, output: &mut [u8]) -> io::Result<usize> {
        let limit = self.left.unwrap_or(output.len()).min(output.len());

        if limit == 0 && !output.is_empty() {
            return Err(io::Error::from(io::ErrorKind::InvalidData));
        }

        let mut buffer = ReadBuf::new(output.get_mut(..limit).unwrap_or_default());
        let mut context = Context::from_waker(&self.waker);
        polled(Pin::new(&mut self.stream).poll_read(&mut context, &mut buffer))?;
        let read = buffer.filled().len();

        if let Some(left) = &mut self.left {
            *left -= read;
        }

        Ok(read)
    }
}

impl<S: AsyncWrite + Unpin> Write for PollStream<S> {
    fn write(&mut self, bytes: &[u8]) -> io::Result<usize> {
        let mut context = Context::from_waker(&self.waker);

        polled(Pin::new(&mut self.stream).poll_write(&mut context, bytes))
    }

    fn flush(&mut self) -> io::Result<()> {
        let mut context = Context::from_waker(&self.waker);

        polled(Pin::new(&mut self.stream).poll_flush(&mut context))
    }
}

fn polled<T>(result: Poll<io::Result<T>>) -> io::Result<T> {
    match result {
        Poll::Ready(result) => result,
        Poll::Pending => Err(io::Error::from(io::ErrorKind::WouldBlock)),
    }
}
