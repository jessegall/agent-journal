//! Serves the frozen files admitted by the artifact link grant.

mod copy;
mod grants;
mod request;
mod ticket;
mod usage;

use std::cell::RefCell;
use std::collections::HashMap;
use std::io;
use std::net::IpAddr;
use std::os::unix::fs::PermissionsExt;
use std::path::PathBuf;
use std::rc::Rc;
use std::sync::{Arc, Mutex};
use std::time::{Duration, Instant, SystemTime, UNIX_EPOCH};

use serde_json::Value;
use tokio::io::AsyncWriteExt;
use tokio::net::{UnixListener, UnixStream};
use tokio::sync::Semaphore;
use tokio::time::timeout;

use grants::{Grants, Read};
use request::{Input, Request};
use ticket::{Binding, Tickets, digest};
use usage::{Admission, Reservation, Usage};

struct Viewer {
    grants: Grants,
    tickets: RefCell<Tickets>,
    failures: RefCell<Failures>,
    copy_root: PathBuf,
    usage: Arc<Mutex<Usage>>,
    requests: Semaphore,
    sends: Semaphore,
}

#[derive(Default)]
struct Failures {
    clients: HashMap<Option<IpAddr>, u16>,
    minute: u64,
    total: u16,
}

impl Failures {
    fn admit(&mut self, now: u64, client: Option<IpAddr>) -> bool {
        let minute = now / 60;
        if self.minute != minute {
            *self = Self { minute, ..Self::default() };
        }
        if self.total >= 600 || self.clients.get(&client).copied().unwrap_or_default() >= 60 {
            return false;
        }
        self.total += 1;
        *self.clients.entry(client).or_default() += 1;
        true
    }

    fn refund(&mut self, started_at: u64, client: Option<IpAddr>) {
        if self.minute != started_at / 60 {
            return;
        }
        if let Some(count) = self.clients.get_mut(&client) {
            *count -= 1;
            self.total -= 1;
            if *count == 0 {
                self.clients.remove(&client);
            }
        }
    }
}

enum Answer {
    Content { binding: Binding, body: Vec<u8>, digest: Option<String> },
    Missing,
    Unavailable,
    Limited(u64),
}

#[tokio::main(flavor = "current_thread")]
async fn main() {
    if run().await.is_err() {
        eprintln!("artifact viewer stopped");
        std::process::exit(1);
    }
}

async fn run() -> io::Result<()> {
    let password = std::fs::read_to_string(setting("VIEWER_PASSWORD_FILE")?)?;
    let grants = Grants::new(
        &setting("VIEWER_DATABASE_HOST")?,
        &setting("VIEWER_DATABASE")?,
        password.trim_end(),
        setting("VIEWER_BUILD")?,
    );
    let viewer = Rc::new(Viewer {
        grants,
        tickets: RefCell::default(),
        failures: RefCell::default(),
        copy_root: setting("VIEWER_RELEASES")?.into(),
        usage: Arc::new(Mutex::new(Usage::new(
            setting("VIEWER_COUNTERS")?.into(),
            number("VIEWER_PERIOD_START")?,
            number("VIEWER_PERIOD_SECONDS")?,
            number("VIEWER_PERIOD_REQUESTS")?,
            number("VIEWER_PERIOD_BYTES")?,
        )?)),
        requests: Semaphore::new(96),
        sends: Semaphore::new(32),
    });
    let path = setting("VIEWER_SOCKET")?;
    match std::fs::remove_file(&path) {
        Ok(()) => {}
        Err(error) if error.kind() == io::ErrorKind::NotFound => {}
        Err(error) => return Err(error),
    }
    let listener = UnixListener::bind(&path)?;
    std::fs::set_permissions(&path, std::fs::Permissions::from_mode(0o666))?;
    tokio::task::LocalSet::new()
        .run_until(async move {
            loop {
                let (mut socket, _) = listener.accept().await?;
                let viewer = Rc::clone(&viewer);
                tokio::task::spawn_local(async move {
                    let Ok(_request) = viewer.requests.try_acquire() else { return };
                    let _ = viewer.serve(&mut socket).await;
                });
            }
        })
        .await
}

impl Viewer {
    async fn serve(&self, socket: &mut UnixStream) -> io::Result<()> {
        let Ok(Ok(request)) = timeout(Duration::from_secs(5), Request::read(socket)).await else {
            return reply(socket, Answer::Missing).await;
        };
        let screen = matches!(&request.input, Input::Screen(_));
        let _screen = if screen {
            match timeout(Duration::from_secs(1), self.sends.acquire()).await {
                Ok(Ok(slot)) => Some(slot),
                _ => return reply(socket, Answer::Limited(1)).await,
            }
        } else {
            None
        };
        match self.answer(request).await {
            Answer::Content { binding, body, digest } => self.send(socket, binding, &body, digest).await,
            answer => reply(socket, answer).await,
        }
    }

    async fn answer(&self, request: Request) -> Answer {
        match request.input {
            Input::InvalidOpen => {
                let now = seconds();
                if self.failures.borrow_mut().admit(now, request.client) {
                    Answer::Missing
                } else {
                    Answer::Limited(60 - now % 60)
                }
            }
            Input::Open { secret, position } => {
                let now = seconds();
                if !self.failures.borrow_mut().admit(now, request.client) {
                    return Answer::Limited(60 - now % 60);
                }
                let mut binding = Binding {
                    origin: request.origin,
                    door: request.door,
                    link: digest(secret.as_bytes()),
                    generation: 0,
                    release: String::new(),
                    position,
                };
                let grant = self.grants.read(&binding, Read::Open).await;
                if !matches!(grant, Ok(None)) {
                    self.failures.borrow_mut().refund(now, request.client);
                }
                match grant {
                    Ok(Some(grant)) => {
                        binding.generation = grant.generation;
                        binding.release = grant.release.clone();
                        let Some(mut display) =
                            grant.display.and_then(|json| serde_json::from_str::<Value>(&json).ok())
                        else {
                            return Answer::Unavailable;
                        };
                        let Some(display) = display.as_object_mut() else { return Answer::Unavailable };
                        let Ok(Some(ticket)) = self.tickets.borrow_mut().issue(Instant::now(), binding.clone()) else {
                            return Answer::Unavailable;
                        };
                        display.insert("ticket".into(), Value::String(ticket));
                        match serde_json::to_vec(display) {
                            Ok(body) if body.len() <= 128 * 1024 => Answer::Content { binding, body, digest: None },
                            _ => Answer::Unavailable,
                        }
                    }
                    Ok(None) => Answer::Missing,
                    Err(_) => Answer::Unavailable,
                }
            }
            Input::Screen(ticket) => {
                let Some(binding) =
                    self.tickets.borrow_mut().consume(Instant::now(), &ticket, &request.origin, &request.door)
                else {
                    return Answer::Missing;
                };
                let grant = match self.grants.read(&binding, Read::Screen).await {
                    Ok(Some(grant)) => grant,
                    Ok(None) => return Answer::Missing,
                    Err(_) => return Answer::Unavailable,
                };
                let root = self.copy_root.clone();
                let release = binding.release.clone();
                let expected = grant.digest.clone();
                let position = binding.position;
                let length = grant.length;
                let task =
                    tokio::task::spawn_blocking(move || copy::read(&root, &release, position, length, &expected));
                let Ok(Ok(body)) = task.await else { return Answer::Missing };
                Answer::Content { binding, body, digest: Some(grant.digest) }
            }
        }
    }

    async fn send(
        &self,
        socket: &mut UnixStream,
        binding: Binding,
        body: &[u8],
        expected: Option<String>,
    ) -> io::Result<()> {
        let _open = if expected.is_none() {
            match timeout(Duration::from_secs(1), self.sends.acquire()).await {
                Ok(Ok(slot)) => Some(slot),
                _ => return reply(socket, Answer::Limited(1)).await,
            }
        } else {
            None
        };
        let reservation = match self.reserve(binding.release.clone(), body.len() as u64).await {
            Ok(Admission::Reserved(reservation)) => reservation,
            Ok(Admission::Limited(retry)) => return reply(socket, Answer::Limited(retry)).await,
            Err(_) => return reply(socket, Answer::Unavailable).await,
        };
        let check = if expected.is_some() { Read::Screen } else { Read::ConfirmOpen };
        let refusal = match self.grants.read(&binding, check).await {
            Ok(Some(grant))
                if expected.is_none_or(|digest| grant.length == body.len() as u64 && grant.digest == digest) =>
            {
                None
            }
            Ok(_) => Some(Answer::Missing),
            Err(_) => Some(Answer::Unavailable),
        };
        if let Some(answer) = refusal {
            self.settle(reservation, 0).await?;
            return reply(socket, answer).await;
        }
        self.write_reserved(socket, body, reservation).await
    }

    async fn reserve(&self, release: String, length: u64) -> io::Result<Admission> {
        let usage = Arc::clone(&self.usage);
        tokio::task::spawn_blocking(move || {
            usage.lock().map_err(|_| io::ErrorKind::Other)?.reserve(seconds(), &release, length)
        })
        .await
        .map_err(io::Error::other)?
    }

    async fn settle(&self, reservation: Reservation, used: u64) -> io::Result<()> {
        let usage = Arc::clone(&self.usage);
        tokio::task::spawn_blocking(move || usage.lock().map_err(|_| io::ErrorKind::Other)?.settle(reservation, used))
            .await
            .map_err(io::Error::other)?
    }

    async fn write_reserved(&self, socket: &mut UnixStream, body: &[u8], reservation: Reservation) -> io::Result<()> {
        let mut written = 0;
        let result = async {
            write_head(socket, "200 OK", body.len(), None).await?;
            while let Some(remaining) = body.get(written..).filter(|bytes| !bytes.is_empty()) {
                let size = timeout(Duration::from_secs(30), socket.write(remaining)).await??;
                if size == 0 {
                    return Err(io::ErrorKind::WriteZero.into());
                }
                written += size;
            }
            Ok(())
        }
        .await;
        if written < body.len() {
            self.settle(reservation, written as u64).await?;
        }
        result
    }
}

async fn reply(socket: &mut UnixStream, answer: Answer) -> io::Result<()> {
    let (status, retry) = match answer {
        Answer::Missing => ("404 Not Found", None),
        Answer::Limited(seconds) => ("429 Too Many Requests", Some(seconds)),
        _ => ("503 Service Unavailable", None),
    };
    write_head(socket, status, 0, retry).await
}

async fn write_head(socket: &mut UnixStream, status: &str, length: usize, retry: Option<u64>) -> io::Result<()> {
    let retry = retry.map_or_else(String::new, |seconds| format!("Retry-After: {seconds}\r\n"));
    let head = format!("HTTP/1.1 {status}\r\nConnection: close\r\nContent-Length: {length}\r\n{retry}\r\n");
    timeout(Duration::from_secs(30), socket.write_all(head.as_bytes())).await?
}

fn setting(name: &str) -> io::Result<String> {
    std::env::var(name).map_err(io::Error::other)
}

fn number(name: &str) -> io::Result<u64> {
    setting(name)?.parse().map_err(io::Error::other)
}

fn seconds() -> u64 {
    SystemTime::now().duration_since(UNIX_EPOCH).unwrap_or_default().as_secs()
}
