//! Serves the frozen files admitted by a link grant: of an artifact or of a shared page.

mod copy;
mod grants;
#[path = "../../sources.rs"]
mod sources;
mod ticket;
mod usage;
mod view_request;

use std::cell::RefCell;
use std::collections::HashMap;
use std::io;
use std::os::unix::fs::PermissionsExt;
use std::path::PathBuf;
use std::rc::Rc;
use std::sync::{Arc, Mutex};
use std::time::{Duration, Instant, SystemTime, UNIX_EPOCH};

use serde_json::{Map, Value};
use tokio::io::AsyncWriteExt;
use tokio::net::{UnixListener, UnixStream};
use tokio::sync::Semaphore;
use tokio::time::timeout;

use artifact_viewer::answer::write_head;
use artifact_viewer::limit::Failures;
use artifact_viewer::token::{TOKEN_LENGTH, digest};
use artifact_viewer::{seconds, setting};
use copy::Frozen;
use grants::{Grants, Read};
use ticket::{Binding, Kind, Tickets};
use usage::{Admission, Reservation, Usage};
use view_request::{Input, Request};

struct Viewer {
    grants: Grants,
    tickets: RefCell<Tickets>,
    failures: RefCell<Failures>,
    /// The comments sent this minute.
    comments: RefCell<Failures>,
    copy_root: PathBuf,
    /// Where the pages of shared records stand, apart from the releases of artifacts.
    shared_root: PathBuf,
    usage: Arc<Mutex<Usage>>,
    requests: Semaphore,
    sends: Semaphore,
    crowded: Semaphore,
    places: RefCell<HashMap<String, usize>>,
}

/// How many sends one release has at a time.
const RELEASE_SENDS: usize = 8;

/// How many comments one visitor, one link, and all of them, send in a minute.
const COMMENTS_EACH: u16 = 5;
const COMMENTS_ON_A_LINK: u16 = 20;
const COMMENTS_IN_ALL: u16 = 60;

/// How long one transfer takes at most.
const LONGEST_TRANSFER: Duration = Duration::from_secs(5 * 60);

/// What an admitted request is sent: what an open shows, which gets its ticket on the way out, or a screen.
enum Content {
    Open(Map<String, Value>),
    Screen { body: Vec<u8>, digest: String },
}

/// One of the sends of a release, given back when it is dropped.
struct Place<'viewer> {
    places: &'viewer RefCell<HashMap<String, usize>>,
    release: String,
}

impl Drop for Place<'_> {
    fn drop(&mut self) {
        let mut places = self.places.borrow_mut();
        if let Some(taken) = places.get_mut(&self.release) {
            *taken -= 1;
            if *taken == 0 {
                places.remove(&self.release);
            }
        }
    }
}

enum Answer {
    Content { binding: Binding, content: Content },
    Reply(String),
    Missing,
    Locked,
    Unavailable,
    Limited(u64),
}

#[tokio::main(flavor = "current_thread")]
async fn main() {
    if sources::told() {
        return;
    }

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
        failures: RefCell::new(Failures::new(60, 600)),
        comments: RefCell::new(Failures::new(COMMENTS_EACH, COMMENTS_IN_ALL)),
        copy_root: setting("VIEWER_RELEASES")?.into(),
        shared_root: setting("VIEWER_SHARED_COPIES")?.into(),
        usage: Arc::new(Mutex::new(Usage::new(setting("VIEWER_COUNTERS")?.into()))),
        requests: Semaphore::new(96),
        sends: Semaphore::new(32),
        crowded: Semaphore::new(1),
        places: RefCell::default(),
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
        let screen = matches!(&request.input, Input::Screen(_) | Input::Play(_));
        let _screen = if screen {
            match timeout(Duration::from_secs(1), self.sends.acquire()).await {
                Ok(Ok(slot)) => Some(slot),
                _ => return reply(socket, Answer::Limited(1)).await,
            }
        } else {
            None
        };
        match self.answer(request).await {
            Answer::Content { binding, content } => self.send(socket, binding, content).await,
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
            Input::Open { secret, position, password, comment, play, preview } => {
                let now = seconds();
                let within = self.failures.borrow_mut().admit(now, request.client);
                let mut binding = Binding {
                    origin: request.origin,
                    door: request.door,
                    link: digest(secret.as_bytes()),
                    generation: 0,
                    release: String::new(),
                    position,
                    password: password.map(|key| digest(key.as_bytes())),
                    kind: if comment {
                        Kind::Comment
                    } else if play {
                        Kind::Play
                    } else {
                        Kind::Screen
                    },
                    preview,
                };
                let (grant, locked) = {
                    // Over the limit one lookup runs at a time, and only a wrong link is told to wait.
                    let _turn = if within { None } else { self.crowded.acquire().await.ok() };
                    let grant = self.grants.read(&binding, Read::Open).await;
                    let locked = match grant {
                        Ok(None) if !binding.preview => self.grants.asks_password(&binding).await.unwrap_or(false),
                        _ => false,
                    };
                    (grant, locked)
                };
                // Only a wrong link and a wrong password count; being asked for the password is neither.
                if within && (!matches!(grant, Ok(None)) || (locked && binding.password.is_none())) {
                    self.failures.borrow_mut().refund(now, request.client);
                }
                match grant {
                    Ok(Some(grant)) => {
                        binding.generation = grant.generation;
                        binding.release = grant.release.clone();
                        match grant.display.and_then(|json| serde_json::from_str::<Map<String, Value>>(&json).ok()) {
                            Some(display) => match binding.kind {
                                Kind::Comment => self.ticket_when(binding, &display, "comments"),
                                Kind::Play => self.ticket_when(binding, &display, "plays"),
                                Kind::Screen => Answer::Content { binding, content: Content::Open(display) },
                            },
                            None => Answer::Unavailable,
                        }
                    }
                    Ok(None) if locked && (within || binding.password.is_none()) => Answer::Locked,
                    Ok(None) if within => Answer::Missing,
                    Ok(None) => Answer::Limited(60 - now % 60),
                    Err(_) => Answer::Unavailable,
                }
            }
            Input::Comment { ticket, name, text } => {
                let Some(binding) = self.tickets.borrow_mut().consume(
                    Instant::now(),
                    &ticket,
                    &request.origin,
                    &request.door,
                    Kind::Comment,
                ) else {
                    return Answer::Missing;
                };
                // Only a ticket that was given out takes a place, so made-up ones leave it to the visitors.
                let now = seconds();
                if !self.comments.borrow_mut().admit_on_link(now, request.client, &binding.link, COMMENTS_ON_A_LINK) {
                    return Answer::Limited(60 - now % 60);
                }
                let Ok(id) = ulid() else { return Answer::Unavailable };
                match self.grants.add_comment(&binding, &id, &name, &text).await {
                    Ok(sent) => Answer::Reply(format!(r#"{{"sent":{sent}}}"#)),
                    Err(_) => Answer::Unavailable,
                }
            }
            Input::Screen(ticket) => self.frozen(&ticket, &request.origin, &request.door, Kind::Screen).await,
            Input::Play(ticket) => self.frozen(&ticket, &request.origin, &request.door, Kind::Play).await,
        }
    }

    /// The frozen file a ticket of the kind opens, once.
    async fn frozen(&self, ticket: &str, origin: &str, door: &str, kind: Kind) -> Answer {
        let Some(binding) = self.tickets.borrow_mut().consume(Instant::now(), ticket, origin, door, kind) else {
            return Answer::Missing;
        };
        let grant = match self.grants.read(&binding, Self::read_of(kind)).await {
            Ok(Some(grant)) => grant,
            Ok(None) => return Answer::Missing,
            Err(_) => return Answer::Unavailable,
        };
        let root = if grant.shared { &self.shared_root } else { &self.copy_root }.clone();
        let release = binding.release.clone();
        let expected = grant.digest.clone();
        let frozen = if kind == Kind::Play { Frozen::Playing } else { Frozen::Screen(binding.position) };
        let length = grant.length;
        let task = tokio::task::spawn_blocking(move || copy::read(&root, &release, frozen, length, &expected));
        let Ok(Ok(body)) = task.await else { return Answer::Missing };
        Answer::Content { binding, content: Content::Screen { body, digest: grant.digest } }
    }

    /// What the database is asked for the file of a ticket of the kind.
    fn read_of(kind: Kind) -> Read {
        if kind == Kind::Play { Read::Play } else { Read::Screen }
    }

    /// A ticket for one comment or one play, when the display says the link gives it.
    fn ticket_when(&self, binding: Binding, display: &Map<String, Value>, what: &str) -> Answer {
        if display.get(what) != Some(&Value::Bool(true)) {
            return Answer::Reply(r#"{"closed":true}"#.to_owned());
        }
        match self.tickets.borrow_mut().issue(Instant::now(), binding) {
            Ok(Some(ticket)) => Answer::Reply(format!(r#"{{"ticket":"{ticket}"}}"#)),
            Ok(None) => Answer::Limited(30),
            Err(_) => Answer::Unavailable,
        }
    }

    async fn send(&self, socket: &mut UnixStream, binding: Binding, content: Content) -> io::Result<()> {
        let (mut body, expected, mut display) = match content {
            // Room is reserved for the reply as long as it is with its ticket.
            Content::Open(mut display) => (with_ticket(&mut display, "0".repeat(TOKEN_LENGTH))?, None, Some(display)),
            Content::Screen { body, digest } => (body, Some(digest), None),
        };
        if display.is_some() && body.len() > 128 * 1024 {
            return reply(socket, Answer::Unavailable).await;
        }
        let _open = if expected.is_none() {
            match timeout(Duration::from_secs(1), self.sends.acquire()).await {
                Ok(Ok(slot)) => Some(slot),
                _ => return reply(socket, Answer::Limited(1)).await,
            }
        } else {
            None
        };
        let reservation = match self.reserve(&binding, body.len() as u64).await {
            Ok(Admission::Reserved(reservation)) => reservation,
            Ok(Admission::Limited(retry)) => return reply(socket, Answer::Limited(retry)).await,
            Err(_) => return reply(socket, Answer::Unavailable).await,
        };
        let check = if expected.is_some() { Self::read_of(binding.kind) } else { Read::ConfirmOpen };
        let is_previewed_play = binding.preview && binding.kind == Kind::Play;
        let noted = is_previewed_play.then(|| binding.clone());
        let mut refusal = match self.grants.read(&binding, check).await {
            Ok(Some(grant))
                if expected.is_none_or(|digest| grant.length == body.len() as u64 && grant.digest == digest) =>
            {
                None
            }
            Ok(_) => Some(Answer::Missing),
            Err(_) => Some(Answer::Unavailable),
        };
        if let (None, Some(display)) = (&refusal, display.as_mut()) {
            let ticket = self.tickets.borrow_mut().issue(Instant::now(), binding);
            match ticket {
                Ok(Some(ticket)) => body = with_ticket(display, ticket)?,
                Ok(None) => refusal = Some(Answer::Limited(30)),
                Err(_) => refusal = Some(Answer::Unavailable),
            }
        }
        if let Some(answer) = refusal {
            self.settle(reservation, 0).await?;
            return reply(socket, answer).await;
        }
        let sent = self.write_reserved(socket, &body, reservation).await?;
        if let (true, Some(binding)) = (sent, noted) {
            self.grants.note_preview(&binding).await?;
        }
        Ok(())
    }

    /// Takes one of the sends of the release, if one is free.
    fn place(&self, release: &str) -> Option<Place<'_>> {
        let mut places = self.places.borrow_mut();
        let taken = places.entry(release.to_owned()).or_default();
        if *taken >= RELEASE_SENDS {
            return None;
        }
        *taken += 1;
        Some(Place { places: &self.places, release: release.to_owned() })
    }

    async fn reserve(&self, binding: &Binding, length: u64) -> io::Result<Admission> {
        let usage = Arc::clone(&self.usage);
        let release = binding.release.clone();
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

    async fn write_reserved(&self, socket: &mut UnixStream, body: &[u8], reservation: Reservation) -> io::Result<bool> {
        let Some(_place) = self.place(reservation.release()) else {
            self.settle(reservation, 0).await?;
            reply(socket, Answer::Limited(1)).await?;
            return Ok(false);
        };
        let mut written = 0;
        let transfer = async {
            write_head(socket, "200 OK", body.len(), None).await?;
            while let Some(remaining) = body.get(written..).filter(|bytes| !bytes.is_empty()) {
                let size = timeout(Duration::from_secs(30), socket.write(remaining)).await??;
                if size == 0 {
                    return Err(io::ErrorKind::WriteZero.into());
                }
                written += size;
            }
            Ok::<_, io::Error>(())
        };
        let result = timeout(LONGEST_TRANSFER, transfer).await.unwrap_or_else(|late| Err(late.into()));
        if written < body.len() {
            self.settle(reservation, written as u64).await?;
        }
        result.map(|()| true)
    }
}

/// The reply of an open with the ticket in it.
fn with_ticket(display: &mut Map<String, Value>, ticket: String) -> io::Result<Vec<u8>> {
    display.insert("ticket".into(), Value::String(ticket));
    serde_json::to_vec(display).map_err(io::Error::other)
}

async fn reply(socket: &mut UnixStream, answer: Answer) -> io::Result<()> {
    let (status, retry) = match answer {
        Answer::Reply(body) => {
            write_head(socket, "200 OK", body.len(), None).await?;
            return timeout(Duration::from_secs(30), socket.write_all(body.as_bytes())).await?;
        }
        Answer::Missing => ("404 Not Found", None),

        Answer::Locked => ("401 Unauthorized", None),
        Answer::Limited(seconds) => ("429 Too Many Requests", Some(seconds)),
        _ => ("503 Service Unavailable", None),
    };
    write_head(socket, status, 0, retry).await
}

/// A new id as the journal writes its own: the time in milliseconds, then chance, in 26 characters.
fn ulid() -> io::Result<String> {
    const LETTERS: &[u8; 32] = b"0123456789abcdefghjkmnpqrstvwxyz";
    let mut chance = [0; 16];
    getrandom::fill(&mut chance).map_err(|_| io::Error::other("randomness unavailable"))?;
    let millis = SystemTime::now().duration_since(UNIX_EPOCH).unwrap_or_default().as_millis();
    let value = millis << 80 | u128::from_be_bytes(chance) >> 48;
    let letters = (0..26).filter_map(|place| LETTERS.get((value >> (125 - 5 * place) & 31) as usize));
    Ok(letters.map(|&letter| char::from(letter)).collect())
}

#[cfg(test)]
mod tests {
    use super::*;
    use artifact_viewer::token;
    use std::net::IpAddr;
    use tokio::io::AsyncReadExt;
    use tokio::task::LocalSet;

    const RELEASE: &str = "01abcdefghjkmnpqrstvwxyz01";

    fn viewer(folder: &std::path::Path) -> io::Result<Viewer> {
        std::fs::create_dir(folder)?;
        std::fs::write(folder.join("totals"), b"{}")?;
        Ok(Viewer {
            grants: Grants::new(&folder.to_string_lossy(), "journal", "password", "build".into()),
            tickets: RefCell::default(),
            failures: RefCell::new(Failures::new(60, 600)),
            comments: RefCell::new(Failures::new(COMMENTS_EACH, COMMENTS_IN_ALL)),
            copy_root: folder.to_owned(),
            shared_root: folder.join("shared"),
            usage: Arc::new(Mutex::new(Usage::new(folder.to_owned()))),
            requests: Semaphore::new(96),
            sends: Semaphore::new(32),
            crowded: Semaphore::new(1),
            places: RefCell::default(),
        })
    }

    fn open(secret: &str) -> Request {
        Request {
            origin: "https://journal.example".into(),
            door: "tunnel".into(),
            client: None,
            input: Input::Open {
                secret: secret.into(),
                position: 1,
                password: None,
                comment: false,
                play: false,
                preview: false,
            },
        }
    }

    fn wrong() -> Request {
        Request { input: Input::InvalidOpen, ..open("") }
    }

    #[tokio::test]
    async fn a_link_is_looked_up_however_many_wrong_ones_came_before() -> io::Result<()> {
        let folder = std::env::temp_dir().join(token::random()?);
        let viewer = viewer(&folder)?;

        for _ in 0..60 {
            assert!(matches!(viewer.answer(wrong()).await, Answer::Missing));
        }

        assert!(matches!(viewer.answer(wrong()).await, Answer::Limited(_)));
        assert!(matches!(viewer.answer(open(&token::random()?)).await, Answer::Unavailable));

        std::fs::remove_dir_all(folder)
    }

    /// Answers as the database does for one link with one screen of five bytes.
    async fn database(folder: &std::path::Path) -> io::Result<()> {
        database_that(folder, false).await
    }

    /// Answers as the database does: for the link above, or, when protected, for one that asks for a password.
    async fn database_that(folder: &std::path::Path, protected: bool) -> io::Result<()> {
        database_of(folder, protected, false).await
    }

    /// Answers as the database does, with the grant of a shared page when asked to.
    async fn database_of(folder: &std::path::Path, protected: bool, shared: bool) -> io::Result<()> {
        let listener = UnixListener::bind(folder.join(".s.PGSQL.5432"))?;
        tokio::spawn(async move {
            while let Ok((socket, _)) = listener.accept().await {
                tokio::spawn(queries(socket, protected, shared));
            }
        });
        Ok(())
    }

    async fn queries(mut socket: UnixStream, protected: bool, shared: bool) -> io::Result<()> {
        let mut asks = false;
        let mut notes = false;
        let mut types: &[i32] = &[];
        let length = socket.read_i32().await?;
        socket.read_exact(&mut vec![0; length as usize - 4]).await?;
        message(&mut socket, b'R', &0_i32.to_be_bytes()).await?;
        message(&mut socket, b'Z', b"I").await?;
        loop {
            let tag = socket.read_u8().await?;
            let length = socket.read_i32().await?;
            let mut body = vec![0; length as usize - 4];
            socket.read_exact(&mut body).await?;
            match tag {
                b'P' => {
                    let query = String::from_utf8_lossy(&body);
                    asks = query.contains("asks_password");
                    notes = query.contains("note_preview");
                    types = types_of(&query);
                    message(&mut socket, b'1', &[]).await?;
                }
                b'D' if asks => {
                    let mut parameters = 4_i16.to_be_bytes().to_vec();
                    for _ in 0..4 {
                        parameters.extend(25_i32.to_be_bytes());
                    }
                    message(&mut socket, b't', &parameters).await?;
                    let mut columns = 1_i16.to_be_bytes().to_vec();
                    columns.extend(b"asks_password\0");
                    columns.extend([0; 6]);
                    columns.extend(16_i32.to_be_bytes());
                    columns.extend([0, 1]);
                    columns.extend([255; 4]);
                    columns.extend([0; 2]);
                    message(&mut socket, b'T', &columns).await?;
                }
                b'E' if asks => {
                    let mut row = 1_i16.to_be_bytes().to_vec();
                    row.extend(1_i32.to_be_bytes());
                    row.push(1);
                    message(&mut socket, b'D', &row).await?;
                    message(&mut socket, b'C', b"SELECT 1\0").await?;
                }
                b'D' if notes => {
                    message(&mut socket, b't', &parameter_types(types)).await?;
                    let mut columns = 1_i16.to_be_bytes().to_vec();
                    columns.extend(b"note_preview\0");
                    columns.extend([0; 6]);
                    columns.extend(16_i32.to_be_bytes());
                    columns.extend([0, 1]);
                    columns.extend([255; 4]);
                    columns.extend([0; 2]);
                    message(&mut socket, b'T', &columns).await?;
                }
                b'E' if notes => {
                    let mut row = 1_i16.to_be_bytes().to_vec();
                    row.extend(1_i32.to_be_bytes());
                    row.push(1);
                    message(&mut socket, b'D', &row).await?;
                    message(&mut socket, b'C', b"SELECT 1\0").await?;
                }
                // Begin and commit of the one write.
                b'Q' => {
                    message(&mut socket, b'C', b"COMMIT\0").await?;
                    message(&mut socket, b'Z', b"I").await?;
                }
                b'E' if protected => message(&mut socket, b'C', b"SELECT 0\0").await?,
                b'D' => {
                    message(&mut socket, b't', &parameter_types(types)).await?;
                    let mut columns = 6_i16.to_be_bytes().to_vec();
                    for (name, kind) in [
                        ("shared", 16_i32),
                        ("release_id", 25),
                        ("generation", 20),
                        ("length", 20),
                        ("digest", 25),
                        ("display", 25),
                    ] {
                        columns.extend(name.as_bytes());
                        columns.extend([0; 7]);
                        columns.extend(kind.to_be_bytes());
                        columns.extend([255; 6]);
                        columns.extend([0; 2]);
                    }
                    message(&mut socket, b'T', &columns).await?;
                }
                b'B' => message(&mut socket, b'2', &[]).await?,
                b'E' => {
                    let hash = digest(b"hello");
                    let values: [&[u8]; 6] = [
                        &[u8::from(shared)],
                        RELEASE.as_bytes(),
                        &1_i64.to_be_bytes(),
                        &5_i64.to_be_bytes(),
                        hash.as_bytes(),
                        br#"{"title":"Orders","plays":true}"#,
                    ];
                    let mut row = 6_i16.to_be_bytes().to_vec();
                    for value in values {
                        row.extend((value.len() as i32).to_be_bytes());
                        row.extend(value);
                    }
                    message(&mut socket, b'D', &row).await?;
                    message(&mut socket, b'C', b"SELECT 1\0").await?;
                }
                b'C' => message(&mut socket, b'3', &[]).await?,
                b'S' => message(&mut socket, b'Z', b"I").await?,
                _ => return Ok(()),
            }
        }
    }

    /// The types of the parameters of the query, as the database has them.
    fn types_of(query: &str) -> &'static [i32] {
        if query.contains("read_play_preview") || query.contains("note_preview") {
            &[25, 25, 25, 25, 25]
        } else if query.contains("read_play") {
            &[25, 25, 25, 25, 20, 25]
        } else if query.contains("read_preview") {
            &[25, 25, 25, 23, 25, 25]
        } else {
            &[25, 25, 25, 23, 25, 20, 25, 25]
        }
    }

    fn parameter_types(types: &[i32]) -> Vec<u8> {
        let mut parameters = (types.len() as i16).to_be_bytes().to_vec();
        for kind in types {
            parameters.extend(kind.to_be_bytes());
        }
        parameters
    }

    async fn message(socket: &mut UnixStream, tag: u8, body: &[u8]) -> io::Result<()> {
        socket.write_u8(tag).await?;
        socket.write_i32(body.len() as i32 + 4).await?;
        socket.write_all(body).await
    }

    async fn answer_to(
        viewer: &Viewer,
        path: &str,
        mode: &str,
        destination: &str,
        kind: &str,
        body: &str,
    ) -> io::Result<String> {
        let (mut client, mut socket) = UnixStream::pair()?;
        let request = format!(
            "POST /view/{path} HTTP/1.1\r\nJournal-View-Host: journal.example\r\nJournal-View-Door: tunnel\r\n\
             Journal-View-Open: 1\r\nOrigin: null\r\nSec-Fetch-Site: same-origin\r\nSec-Fetch-Mode: {mode}\r\n\
             Sec-Fetch-Dest: {destination}\r\nContent-Type: {kind}\r\nSec-CH-UA: \"Chromium\";v=\"158\"\r\n\
             Content-Length: {}\r\n\r\n{body}",
            body.len(),
        );
        client.write_all(request.as_bytes()).await?;
        viewer.serve(&mut socket).await?;
        drop(socket);
        let mut answer = String::new();
        client.read_to_string(&mut answer).await?;
        Ok(answer)
    }

    async fn answer_to_an_open(viewer: &Viewer) -> io::Result<String> {
        let body = format!(r#"{{"secret":"{}","position":1}}"#, token::random()?);
        answer_to(viewer, "open", "same-origin", "empty", "application/json", &body).await
    }

    #[tokio::test]
    async fn a_link_with_a_password_asks_for_it_however_many_wrong_ones_came_before() -> io::Result<()> {
        let folder = std::env::temp_dir().join(artifact_viewer::token::random()?);
        let viewer = viewer(&folder)?;
        database_that(&folder, true).await?;

        for _ in 0..60 {
            viewer.answer(wrong()).await;
        }

        let secret = artifact_viewer::token::random()?;
        let mut tried = open(&secret);
        tried.input = Input::Open {
            secret,
            position: 1,
            password: Some("guess".into()),
            comment: false,
            play: false,
            preview: false,
        };

        assert!(matches!(viewer.answer(open(&artifact_viewer::token::random()?)).await, Answer::Locked));
        assert!(matches!(viewer.answer(tried).await, Answer::Limited(_)));

        std::fs::remove_dir_all(folder)
    }

    #[tokio::test]
    async fn a_link_over_its_limit_is_given_no_ticket() -> io::Result<()> {
        let folder = std::env::temp_dir().join(token::random()?);
        let viewer = viewer(&folder)?;
        let full = format!(r#"{{"hour":{{"period":{},"count":1,"bytes":4294967296}}}}"#, seconds() / 3600);
        std::fs::write(folder.join("totals"), full)?;
        database(&folder).await?;

        assert!(answer_to_an_open(&viewer).await?.starts_with("HTTP/1.1 429"));
        assert_eq!(viewer.tickets.borrow().held(), 0);

        std::fs::remove_dir_all(folder)
    }

    #[tokio::test]
    async fn an_admitted_link_gets_a_ticket_that_shows_its_screen_once() -> io::Result<()> {
        let folder = std::env::temp_dir().join(token::random()?);
        let viewer = viewer(&folder)?;
        std::fs::create_dir(folder.join(RELEASE))?;
        std::fs::write(folder.join(RELEASE).join("1"), "hello")?;
        database(&folder).await?;

        let open = answer_to_an_open(&viewer).await?;
        let (_, json) = open.split_once("\r\n\r\n").ok_or(io::ErrorKind::InvalidData)?;
        let display: Value = serde_json::from_str(json)?;
        let form = format!("ticket={}", display.get("ticket").and_then(Value::as_str).unwrap_or_default());
        let kind = "application/x-www-form-urlencoded";

        assert_eq!(display.get("title").and_then(Value::as_str), Some("Orders"));
        assert!(answer_to(&viewer, "screen", "navigate", "iframe", kind, &form).await?.ends_with("\r\n\r\nhello"));
        assert!(answer_to(&viewer, "screen", "navigate", "iframe", kind, &form).await?.starts_with("HTTP/1.1 404"));

        std::fs::remove_dir_all(folder)
    }

    #[tokio::test]
    async fn the_screen_of_a_shared_page_is_read_from_the_folder_of_the_shared_pages() -> io::Result<()> {
        let folder = std::env::temp_dir().join(artifact_viewer::token::random()?);
        let viewer = viewer(&folder)?;
        std::fs::create_dir(folder.join(RELEASE))?;
        std::fs::write(folder.join(RELEASE).join("1"), "other")?;
        std::fs::create_dir_all(folder.join("shared").join(RELEASE))?;
        std::fs::write(folder.join("shared").join(RELEASE).join("1"), "hello")?;
        database_of(&folder, false, true).await?;

        let open = answer_to_an_open(&viewer).await?;
        let (_, json) = open.split_once("\r\n\r\n").ok_or(io::ErrorKind::InvalidData)?;
        let display: Value = serde_json::from_str(json)?;
        let form = format!("ticket={}", display.get("ticket").and_then(Value::as_str).unwrap_or_default());
        let kind = "application/x-www-form-urlencoded";

        assert!(answer_to(&viewer, "screen", "navigate", "iframe", kind, &form).await?.ends_with("\r\n\r\nhello"));

        std::fs::remove_dir_all(folder)
    }

    /// A viewer whose copy has a playing file, and the form of the ticket an open for a play of it gave.
    async fn asked_to_play(folder: &std::path::Path, preview: bool) -> io::Result<(Viewer, String)> {
        let viewer = viewer(folder)?;
        std::fs::create_dir(folder.join(RELEASE))?;
        std::fs::write(folder.join(RELEASE).join("play"), "hello")?;
        database(folder).await?;

        let secret = token::random()?;
        let body = format!(r#"{{"secret":"{secret}","position":1,"play":true,"preview":{preview}}}"#);
        let open = answer_to(&viewer, "open", "same-origin", "empty", "application/json", &body).await?;
        let (_, json) = open.split_once("\r\n\r\n").ok_or(io::ErrorKind::InvalidData)?;
        let reply: Value = serde_json::from_str(json)?;
        let ticket = reply.get("ticket").and_then(Value::as_str).unwrap_or_default();

        Ok((viewer, format!("ticket={ticket}")))
    }

    async fn post_ticket(viewer: &Viewer, path: &str, form: &str) -> io::Result<String> {
        answer_to(viewer, path, "navigate", "iframe", "application/x-www-form-urlencoded", form).await
    }

    #[tokio::test]
    async fn a_play_ticket_gives_the_playing_file_once() -> io::Result<()> {
        for preview in [false, true] {
            let folder = std::env::temp_dir().join(token::random()?);
            let (viewer, form) = asked_to_play(&folder, preview).await?;

            assert!(post_ticket(&viewer, "play", &form).await?.ends_with("\r\n\r\nhello"));
            assert!(post_ticket(&viewer, "play", &form).await?.starts_with("HTTP/1.1 404"));

            std::fs::remove_dir_all(folder)?;
        }
        Ok(())
    }

    #[tokio::test]
    async fn a_play_ticket_opens_no_screen() -> io::Result<()> {
        let folder = std::env::temp_dir().join(token::random()?);
        let (viewer, form) = asked_to_play(&folder, false).await?;

        assert!(post_ticket(&viewer, "screen", &form).await?.starts_with("HTTP/1.1 404"));
        assert!(post_ticket(&viewer, "play", &form).await?.starts_with("HTTP/1.1 404"));

        std::fs::remove_dir_all(folder)
    }

    #[test]
    fn a_new_id_is_one_the_journal_reads() -> io::Result<()> {
        let id = ulid()?;

        assert_eq!(id.len(), 26);
        assert!(id.starts_with('0'));
        assert!(id.bytes().all(|byte| byte.is_ascii_digit() || byte.is_ascii_lowercase()));
        assert_ne!(id, ulid()?);
        Ok(())
    }

    #[tokio::test]
    async fn a_link_that_takes_no_comments_gives_no_ticket_for_one() -> io::Result<()> {
        let folder = std::env::temp_dir().join(artifact_viewer::token::random()?);
        let viewer = viewer(&folder)?;
        database(&folder).await?;
        let body = format!(r#"{{"secret":"{}","position":1,"comment":true}}"#, artifact_viewer::token::random()?);

        let answer = answer_to(&viewer, "open", "same-origin", "empty", "application/json", &body).await?;

        assert!(answer.ends_with("{\"closed\":true}"));
        assert_eq!(viewer.tickets.borrow().held(), 0);

        std::fs::remove_dir_all(folder)
    }

    #[tokio::test]
    async fn made_up_tickets_take_no_room_from_a_visitor_with_a_link() -> io::Result<()> {
        let folder = std::env::temp_dir().join(artifact_viewer::token::random()?);
        let viewer = viewer(&folder)?;

        for _ in 0..COMMENTS_IN_ALL + 1 {
            assert_eq!(comment_status(&viewer, &artifact_viewer::token::random()?).await?, "404");
        }

        assert_ne!(comment_status(&viewer, &comment_ticket_for(&viewer)?).await?, "429");

        std::fs::remove_dir_all(folder)
    }

    #[tokio::test]
    async fn a_visitor_sends_at_most_five_comments_a_minute() -> io::Result<()> {
        let folder = std::env::temp_dir().join(artifact_viewer::token::random()?);
        let viewer = viewer(&folder)?;
        let mut limited = Vec::new();

        for _ in 0..6 {
            limited.push(comment_status(&viewer, &comment_ticket_for(&viewer)?).await? == "429");
        }

        assert_eq!(limited, [false, false, false, false, false, true]);

        std::fs::remove_dir_all(folder)
    }

    #[test]
    fn one_link_leaves_room_for_comments_on_the_others() {
        let mut comments = Failures::new(COMMENTS_EACH, COMMENTS_IN_ALL);
        let network = |number: u8| Some(IpAddr::from([10, 0, 0, number]));

        let taken =
            (0..30).filter(|number| comments.admit_on_link(60, network(*number), "first", COMMENTS_ON_A_LINK)).count();

        assert_eq!(taken, usize::from(COMMENTS_ON_A_LINK));
        assert!(comments.admit_on_link(60, network(40), "second", COMMENTS_ON_A_LINK));
    }

    async fn comment_status(viewer: &Viewer, ticket: &str) -> io::Result<String> {
        let body = format!(r#"{{"ticket":"{ticket}","name":"Noa","text":"Nice"}}"#);
        let answer = answer_to(viewer, "comment", "same-origin", "empty", "application/json", &body).await?;
        Ok(answer.get(9..12).unwrap_or_default().to_owned())
    }

    fn comment_ticket_for(viewer: &Viewer) -> io::Result<String> {
        let binding = Binding {
            origin: "https://journal.example".into(),
            door: "tunnel".into(),
            link: digest(b"link"),
            password: None,
            kind: Kind::Comment,
            preview: false,
            generation: 1,
            release: RELEASE.into(),
            position: 1,
        };
        let ticket = viewer.tickets.borrow_mut().issue(Instant::now(), binding)?;
        ticket.ok_or_else(|| io::Error::other("no ticket"))
    }

    async fn room_for(viewer: &Viewer, release: &str, length: usize) -> io::Result<Reservation> {
        let binding = Binding {
            origin: "https://journal.example".into(),
            door: "direct".into(),
            link: digest(b"link"),
            password: None,
            kind: Kind::Screen,
            preview: false,
            generation: 1,
            release: release.into(),
            position: 1,
        };
        match viewer.reserve(&binding, length as u64).await? {
            Admission::Reserved(reservation) => Ok(reservation),
            Admission::Limited(_) => Err(io::Error::other("no room")),
        }
    }

    /// Begins sending a large screen to a reader who takes only the status.
    async fn status_of_a_started_send(viewer: &Rc<Viewer>, release: &str) -> io::Result<(String, UnixStream)> {
        let body = vec![0; 4 * 1024 * 1024];
        let reservation = room_for(viewer, release, body.len()).await?;
        let (mut client, mut socket) = UnixStream::pair()?;
        let viewer = Rc::clone(viewer);
        tokio::task::spawn_local(async move { viewer.write_reserved(&mut socket, &body, reservation).await });
        let mut status = [0; 12];
        client.read_exact(&mut status).await?;
        Ok((String::from_utf8_lossy(&status).into_owned(), client))
    }

    #[tokio::test]
    async fn one_release_has_at_most_eight_sends() -> io::Result<()> {
        let folder = std::env::temp_dir().join(token::random()?);
        let viewer = Rc::new(viewer(&folder)?);

        LocalSet::new()
            .run_until(async {
                let mut readers = Vec::new();
                for _ in 0..8 {
                    readers.push(status_of_a_started_send(&viewer, RELEASE).await?);
                }
                assert_eq!(status_of_a_started_send(&viewer, RELEASE).await?.0, "HTTP/1.1 429");
                let other = "01abcdefghjkmnpqrstvwxyz02";
                assert_eq!(status_of_a_started_send(&viewer, other).await?.0, "HTTP/1.1 200");
                Ok::<_, io::Error>(())
            })
            .await?;

        std::fs::remove_dir_all(folder)
    }

    #[tokio::test(start_paused = true)]
    async fn a_transfer_ends_after_five_minutes() -> io::Result<()> {
        let folder = std::env::temp_dir().join(token::random()?);
        let viewer = viewer(&folder)?;
        let body = vec![0; 16 * 1024 * 1024];
        let reservation = room_for(&viewer, RELEASE, body.len()).await?;
        let (client, mut socket) = UnixStream::pair()?;
        // Takes what is there every twenty seconds, so the transfer never stands still.
        tokio::spawn(async move {
            let mut taken = vec![0; 64 * 1024];
            loop {
                tokio::time::sleep(Duration::from_secs(20)).await;
                while client.try_read(&mut taken).is_ok_and(|size| size > 0) {}
            }
        });

        let started = tokio::time::Instant::now();
        let sent = viewer.write_reserved(&mut socket, &body, reservation).await;

        assert!(sent.is_err());
        assert_eq!(started.elapsed().as_secs(), 300);

        std::fs::remove_dir_all(folder)
    }
}
