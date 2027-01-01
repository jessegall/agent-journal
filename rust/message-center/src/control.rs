//! Authentication of the private control connection.

use crate::writer::{self, Ask, Handle, Part};
use ring::hmac;
use std::collections::{HashMap, HashSet};
use std::io;
use std::os::unix::fs::{FileTypeExt, PermissionsExt};
use std::path::Path;
use std::path::PathBuf;
use std::sync::Arc;
use tokio::io::AsyncWriteExt;
use tokio::io::{AsyncRead, AsyncReadExt};
use tokio::net::{UnixListener, UnixStream};
use tokio::sync::{mpsc, oneshot};

/// A control request naming one stream.
#[derive(Debug, PartialEq, Eq)]
pub enum Request {
    /// Begin following the named stream.
    Follow(String),
    /// Stop following the named stream.
    Stop(String),
    /// Confirm a contiguous source position.
    Receipt(String, u64),
    /// Wait until a source position has been recorded.
    Wait(String, u64),
    /// Receive recorded frames of the named stream.
    Subscribe(String),
}

/// Reads one bounded control request and rejects names that could address a path.
pub async fn request<R: AsyncRead + Unpin>(source: &mut R) -> io::Result<Request> {
    let length = source.read_u32().await? as usize;
    if length == 0 || length > 1024 {
        return Err(io::ErrorKind::InvalidData.into());
    }
    let mut bytes = vec![0; length];
    source.read_exact(&mut bytes).await?;
    let value: serde_json::Value = serde_json::from_slice(&bytes).map_err(|_| io::ErrorKind::InvalidData)?;
    let id = value.get("id").and_then(serde_json::Value::as_str).ok_or(io::ErrorKind::InvalidData)?;
    if id.is_empty() || id.len() > 64 || !id.bytes().all(|byte| byte.is_ascii_alphanumeric() || byte == b'-') {
        return Err(io::ErrorKind::InvalidData.into());
    }
    match value.get("action").and_then(serde_json::Value::as_str) {
        Some("follow") => Ok(Request::Follow(id.to_owned())),
        Some("stop") => Ok(Request::Stop(id.to_owned())),
        Some("subscribe") => Ok(Request::Subscribe(id.to_owned())),
        Some("receipt") => {
            let position =
                value.get("position").and_then(serde_json::Value::as_u64).ok_or(io::ErrorKind::InvalidData)?;
            Ok(Request::Receipt(id.to_owned(), position))
        }
        Some("wait") => {
            let position =
                value.get("position").and_then(serde_json::Value::as_u64).ok_or(io::ErrorKind::InvalidData)?;
            Ok(Request::Wait(id.to_owned(), position))
        }
        _ => Err(io::ErrorKind::InvalidData.into()),
    }
}

/// Reads and checks the caller's proof without sending an answer on failure.
pub async fn authenticate<R: AsyncRead + Unpin>(source: &mut R, key: &[u8; 32]) -> io::Result<()> {
    let mut proof = [0; 32];
    source.read_exact(&mut proof).await?;
    let key = hmac::Key::new(hmac::HMAC_SHA256, key);
    hmac::verify(&key, b"journal message center control", &proof).map_err(|_| io::ErrorKind::PermissionDenied.into())
}

/// Opens the private socket for callers holding its separate key.
pub fn bind(path: &Path) -> io::Result<UnixListener> {
    // A socket that an ended program left behind would keep the next one from starting.
    if std::fs::symlink_metadata(path).is_ok_and(|found| found.file_type().is_socket()) {
        std::fs::remove_file(path)?;
    }
    let listener = UnixListener::bind(path)?;
    std::fs::set_permissions(path, std::fs::Permissions::from_mode(0o600))?;
    Ok(listener)
}

/// Accepts bounded authenticated control connections.
pub async fn listen(
    listener: UnixListener,
    key: [u8; 32],
    drivers: PathBuf,
    recovery: PathBuf,
    ledger: crate::DiskLedger,
) -> io::Result<()> {
    let capacity = Arc::new(tokio::sync::Semaphore::new(120));
    let budget = crate::BufferBudget::default();
    let (commands, receiver) = mpsc::channel(40);
    let (left, counting) = (recovery.clone(), ledger.clone());
    let stores = tokio::task::spawn_blocking(move || crate::store::recover(&left, &counting))
        .await
        .map_err(|_| io::Error::other("recovery stopped"))??;
    let kept = stores.into_iter().map(|(id, store)| (id, writer::keep(store, &ledger, budget.clone()))).collect();
    tokio::spawn(run_commands(receiver, kept, drivers, recovery, ledger, budget.clone()));
    loop {
        let (mut socket, _) = listener.accept().await?;
        let Ok(place) = capacity.clone().try_acquire_owned() else { continue };
        let commands = commands.clone();
        let budget = budget.clone();
        tokio::spawn(async move {
            let _place = place;
            if !matches!(
                tokio::time::timeout(std::time::Duration::from_secs(5), authenticate(&mut socket, &key)).await,
                Ok(Ok(()))
            ) {
                return;
            }
            if socket.write_all(b"ready\n").await.is_err() {
                return;
            }
            let Ok(control) = budget.reserve_control().await else { return };
            let Ok(Ok(request)) = tokio::time::timeout(std::time::Duration::from_secs(5), request(&mut socket)).await
            else {
                return;
            };
            let (answer, response) = oneshot::channel();
            if commands.send((request, answer, control)).await.is_err() {
                return;
            }
            match response.await {
                Ok(Reply::Accepted) => {
                    let _ = socket.write_all(b"ok\n").await;
                }
                Ok(Reply::CutOff) => {
                    let _ = socket.write_all(b"cut off\n").await;
                }
                Ok(Reply::Subscription(id, stream, confirmed, finished)) => {
                    if socket.write_all(b"ok\n").await.is_ok() {
                        let _ = subscribe(socket, stream, confirmed, budget).await;
                    }
                    let _ = finished.send((id, Finished::Subscriber)).await;
                }
                _ => {
                    let _ = socket.write_all(b"refused\n").await;
                }
            }
        });
    }
}

enum Reply {
    Accepted,
    Refused,
    CutOff,
    Subscription(String, Handle, u64, mpsc::Sender<(String, Finished)>),
}

enum Finished {
    Wait,
    Subscriber,
}

type Command = (Request, oneshot::Sender<Reply>, tokio::sync::OwnedSemaphorePermit);

/// Hands each request to the writer of its stream.
async fn run_commands(
    mut commands: mpsc::Receiver<Command>,
    mut streams: HashMap<String, Handle>,
    drivers: PathBuf,
    recovery: PathBuf,
    ledger: crate::DiskLedger,
    budget: crate::BufferBudget,
) {
    let mut waits = HashSet::new();
    let mut subscribers = HashSet::new();
    let (finished, mut completed) = mpsc::channel::<(String, Finished)>(120);
    loop {
        let (request, answer, _control) = tokio::select! {
            done = completed.recv() => {
                match done {
                    Some((id, Finished::Wait)) => { waits.remove(&id); }
                    Some((id, Finished::Subscriber)) => { subscribers.remove(&id); }
                    None => {}
                }
                continue;
            }
            command = commands.recv() => { let Some(command) = command else { break }; command }
        };
        // A writer that refused to start has nothing left to answer.
        streams.retain(|_, stream| !stream.asks.is_closed());
        match request {
            Request::Follow(id) => {
                let live = streams.values().filter(|stream| stream.seen.borrow().ended.is_none()).count();
                if streams.contains_key(&id) || live >= 40 {
                    let _ = answer.send(Reply::Refused);
                    continue;
                }
                let (started, starting) = oneshot::channel();
                let stream = writer::follow(
                    drivers.clone(),
                    recovery.join(&id),
                    id.clone(),
                    ledger.clone(),
                    budget.clone(),
                    started,
                );
                streams.insert(id, stream);
                tokio::spawn(async move {
                    let _ = answer.send(reply(starting.await.unwrap_or(false)));
                });
            }
            Request::Stop(id) => ask(streams.get(&id), Ask::Stop, answer),
            Request::Receipt(id, position) => ask(streams.get(&id), |done| Ask::Receipt(position, done), answer),
            Request::Wait(id, position) => {
                let Some(stream) = streams.get(&id).filter(|_| !waits.contains(&id)) else {
                    let _ = answer.send(Reply::Refused);
                    continue;
                };
                waits.insert(id.clone());
                let mut seen = stream.seen.clone();
                let finished = finished.clone();
                tokio::spawn(async move {
                    let accepted = loop {
                        let progress = *seen.borrow_and_update();
                        if progress.position >= position {
                            break true;
                        }
                        if progress.ended.is_some() {
                            break false;
                        }
                        if seen.changed().await.is_err() {
                            break false;
                        }
                    };
                    let _ = finished.send((id, Finished::Wait)).await;
                    let _ = answer.send(reply(accepted));
                });
            }
            Request::Subscribe(id) => {
                if subscribers.contains(&id) {
                    let _ = answer.send(Reply::Refused);
                    continue;
                }
                let Some(stream) = streams.get(&id).cloned() else {
                    let _ = answer.send(Reply::CutOff);
                    continue;
                };
                subscribers.insert(id.clone());
                let finished = finished.clone();
                tokio::spawn(async move {
                    let (done, confirmed) = oneshot::channel();
                    let confirmed = match stream.asks.send(Ask::Subscribe(done)).await {
                        Ok(()) => confirmed.await.ok().flatten(),
                        Err(_) => None,
                    };
                    match confirmed {
                        Some(confirmed) => {
                            let _ = answer.send(Reply::Subscription(id, stream, confirmed, finished));
                        }
                        None => {
                            let _ = finished.send((id, Finished::Subscriber)).await;
                            let _ = answer.send(Reply::CutOff);
                        }
                    }
                });
            }
        }
    }
}

/// Asks a writer for something it accepts or refuses, without waiting for it here.
fn ask(stream: Option<&Handle>, question: impl FnOnce(oneshot::Sender<bool>) -> Ask, answer: oneshot::Sender<Reply>) {
    let Some(asks) = stream.map(|stream| stream.asks.clone()) else {
        let _ = answer.send(Reply::Refused);
        return;
    };
    let (done, result) = oneshot::channel();
    let question = question(done);
    tokio::spawn(async move {
        let accepted = asks.send(question).await.is_ok() && result.await.unwrap_or(false);
        let _ = answer.send(reply(accepted));
    });
}

fn reply(accepted: bool) -> Reply {
    if accepted { Reply::Accepted } else { Reply::Refused }
}

/// Sends the fragments after the receiver's last receipt, in the order of their positions.
async fn subscribe(
    mut socket: UnixStream,
    mut stream: Handle,
    confirmed: u64,
    budget: crate::BufferBudget,
) -> io::Result<()> {
    let mut position = confirmed;
    loop {
        let progress = *stream.seen.borrow_and_update();
        loop {
            let _permit = budget.reserve_delivery().await?;
            let (done, part) = oneshot::channel();
            stream.asks.send(Ask::Next(position, done)).await.map_err(|_| io::ErrorKind::BrokenPipe)?;
            let Some(part) = part.await.map_err(|_| io::ErrorKind::BrokenPipe)?? else { break };
            let Part::Bytes { end, complete, bytes } = part else {
                mark(&mut socket, position, 4).await?;
                continue;
            };
            position = end;
            socket.write_u32(u32::try_from(bytes.len() + 9).map_err(|_| io::ErrorKind::InvalidData)?).await?;
            socket.write_u64(position).await?;
            socket.write_u8(u8::from(complete)).await?;
            socket.write_all(&bytes).await?;
        }
        if let Some(success) = progress.ended {
            return mark(&mut socket, position, if success { 2 } else { 3 }).await;
        }
        let mut probe = [0; 1];
        tokio::select! {
            result = stream.seen.changed() => if result.is_err() { return mark(&mut socket, position, 3).await },
            _ = socket.read(&mut probe) => return Ok(()),
        }
    }
}

/// Writes a frame that carries no bytes, only what happened at a position.
async fn mark(socket: &mut UnixStream, position: u64, kind: u8) -> io::Result<()> {
    socket.write_u32(9).await?;
    socket.write_u64(position).await?;
    socket.write_u8(kind).await
}
