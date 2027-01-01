//! Answers the guests of chats: the page of a guest reads along here, without an account. It mounts no folder and
//! reaches only the database, where it may call its own functions.

mod bell;
mod input;
mod journal;
#[path = "../../../sources.rs"]
mod sources;
mod stream;

use std::cell::RefCell;
use std::collections::HashSet;
use std::io;
use std::os::unix::fs::PermissionsExt;
use std::rc::Rc;
use std::time::Duration;

use artifact_viewer::answer::write_head;
use artifact_viewer::limit::Failures;
use artifact_viewer::token::{digest, random};
use artifact_viewer::{seconds, setting};
use tokio::io::AsyncWriteExt;
use tokio::net::{UnixListener, UnixStream};
use tokio::sync::Semaphore;
use tokio::time::{Instant, timeout};

use bell::{Bell, rung};
use input::{Action, Request, cookie_name};
use journal::Journal;

/// How long a join waits for the journal to take it.
const JOIN_WAIT: Duration = Duration::from_secs(8);

/// How often a join looks again when no ring came.
const LOOK_AGAIN: Duration = Duration::from_millis(500);

/// What a request is answered with when it gets no stream.
enum Answer {
    Json { body: Vec<u8>, cookie: Option<String> },
    Missing,
    Gone { handle: String },
    Unavailable,
    Limited(u64),
}

struct Guests {
    journal: Journal,
    bell: Bell,
    failures: RefCell<Failures>,
    /// The tries to read or leave with a cookie that opened nothing yet: one visitor's never spend another's.
    strangers: RefCell<Failures>,
    /// The visits whose cookie opened before, by the handle of the link and the digest of the cookie.
    opened: RefCell<HashSet<(String, String)>>,
    requests: Semaphore,
    leaves: Semaphore,
    streams: Semaphore,
}

#[tokio::main(flavor = "current_thread")]
async fn main() {
    if sources::told() {
        return;
    }

    if run().await.is_err() {
        eprintln!("guest chat stopped");
        std::process::exit(1);
    }
}

async fn run() -> io::Result<()> {
    let password = std::fs::read_to_string(setting("GUEST_PASSWORD_FILE")?)?;
    let guests = Rc::new(Guests::new(Journal::new(
        &setting("GUEST_DATABASE_HOST")?,
        &setting("GUEST_DATABASE")?,
        password.trim_end(),
        setting("GUEST_BUILD")?,
    )));
    let path = setting("GUEST_SOCKET")?;
    match std::fs::remove_file(&path) {
        Ok(()) => {}
        Err(error) if error.kind() == io::ErrorKind::NotFound => {}
        Err(error) => return Err(error),
    }
    let listener = UnixListener::bind(&path)?;
    std::fs::set_permissions(&path, std::fs::Permissions::from_mode(0o666))?;
    tokio::task::LocalSet::new()
        .run_until(async move {
            tokio::task::spawn_local(guests.bell.clone().listen(guests.journal.connections.config().clone()));
            let connections = Rc::new(Semaphore::new(64));
            loop {
                let (mut socket, _) = listener.accept().await?;
                let guests = Rc::clone(&guests);
                let connections = Rc::clone(&connections);
                tokio::task::spawn_local(async move {
                    let Ok(_connection) = connections.try_acquire() else { return };
                    let _ = guests.serve(&mut socket).await;
                });
            }
        })
        .await
}

impl Guests {
    fn new(journal: Journal) -> Self {
        Self {
            journal,
            bell: Bell::new(),
            failures: RefCell::new(Failures::new(30, 300)),
            strangers: RefCell::new(Failures::new(30, u16::MAX)),
            opened: RefCell::default(),
            requests: Semaphore::new(24),
            // Leaving has places of its own, so a crowd never keeps a guest from it.
            leaves: Semaphore::new(4),
            streams: Semaphore::new(16),
        }
    }

    async fn serve(&self, socket: &mut UnixStream) -> io::Result<()> {
        let Ok(Ok(request)) = timeout(Duration::from_secs(5), Request::read(socket)).await else {
            return reply(socket, Answer::Missing).await;
        };
        if matches!(request.action, Action::Watch) {
            let Ok(_stream) = self.streams.try_acquire() else { return reply(socket, Answer::Limited(30)).await };
            return self.watch(socket, request).await;
        }
        let places = if matches!(request.action, Action::Leave) { &self.leaves } else { &self.requests };
        let Ok(_place) = places.try_acquire() else { return reply(socket, Answer::Limited(1)).await };
        let answer = self.answer(request).await.unwrap_or(Answer::Unavailable);
        reply(socket, answer).await
    }

    async fn answer(&self, request: Request) -> io::Result<Answer> {
        match request.action {
            Action::Prepare { ref invite } => self.prepare(&request, invite).await,
            Action::Join { ref invite, ref role, minutes } => self.join(&request, invite, role, minutes).await,
            Action::Leave => self.leave(&request).await,
            Action::Older { before } => self.older(&request, before).await,
            Action::Watch => Ok(Answer::Missing),
        }
    }

    /// Counts an attempt against the visitor's budget, and gives it back when it is good.
    fn attempt(&self, request: &Request) -> Result<u64, Answer> {
        let now = seconds();
        if self.failures.borrow_mut().admit(now, request.visitor.client) {
            Ok(now)
        } else {
            Err(Answer::Limited(60 - now % 60))
        }
    }

    fn refund(&self, started: u64, request: &Request) {
        self.failures.borrow_mut().refund(started, request.visitor.client);
    }

    /// Counts a try to read or leave, unless the cookie opened this link before; what it gives is settled afterwards.
    fn knock(&self, request: &Request, visit: &(String, String)) -> Result<Option<u64>, Answer> {
        if self.opened.borrow().contains(visit) {
            return Ok(None);
        }
        let now = seconds();
        if self.strangers.borrow_mut().admit(now, request.visitor.client) {
            Ok(Some(now))
        } else {
            Err(Answer::Limited(60 - now % 60))
        }
    }

    /// Gives a try back, and keeps the visit when its cookie opened something.
    fn settle(&self, started: Option<u64>, request: &Request, visit: (String, String), has_opened: bool) {
        if let Some(started) = started {
            self.strangers.borrow_mut().refund(started, request.visitor.client);
        }
        if has_opened {
            self.opened.borrow_mut().insert(visit);
        }
    }

    async fn prepare(&self, request: &Request, invite: &str) -> io::Result<Answer> {
        let started = match self.attempt(request) {
            Ok(started) => started,
            Err(limited) => return Ok(limited),
        };
        let invitation = digest(invite.as_bytes());
        let visitor = &request.visitor;
        let rows = self
            .journal
            .call(
                "SELECT role, minutes, paused FROM guest_chat.prepare($1, $2, $3, $4, $5)",
                &[&request.handle, &invitation, &visitor.origin, &visitor.door, &self.journal.build],
            )
            .await?;
        let Some(row) = rows.first() else { return Ok(Answer::Missing) };
        self.refund(started, request);
        if row.try_get::<_, bool>("paused").map_err(io::Error::other)? {
            return Ok(Answer::Unavailable);
        }
        let minutes: i32 = row.try_get("minutes").map_err(io::Error::other)?;
        let role: String = row.try_get("role").map_err(io::Error::other)?;
        // A cookie the browser holds already is never replaced.
        let session = match &request.session {
            Some(_) => None,
            None => Some(set_cookie(&request.handle, &random()?, u64::try_from(minutes).unwrap_or_default() * 60)),
        };
        let body = serde_json::to_vec(&serde_json::json!({ "role": role, "minutes": minutes }))?;
        Ok(Answer::Json { body, cookie: session })
    }

    async fn join(&self, request: &Request, invite: &str, role: &str, minutes: i32) -> io::Result<Answer> {
        let Some(session) = &request.session else { return Ok(Answer::Missing) };
        let started = match self.attempt(request) {
            Ok(started) => started,
            Err(limited) => return Ok(limited),
        };
        let visitor = &request.visitor;
        let (invitation, cookie) = (digest(invite.as_bytes()), digest(session.as_bytes()));
        let mut rings = self.bell.hear();
        let rows = self
            .journal
            .call(
                "SELECT guest_chat.join($1, $2, $3, $4, $5, $6, $7, $8) AS request",
                &[
                    &request.handle,
                    &invitation,
                    &cookie,
                    &role,
                    &minutes,
                    &visitor.origin,
                    &visitor.door,
                    &self.journal.build,
                ],
            )
            .await?;
        let asked: Option<String> = rows.first().and_then(|row| row.try_get("request").ok());
        let Some(asked) = asked else { return Ok(Answer::Missing) };
        self.refund(started, request);

        let until = Instant::now() + JOIN_WAIT;
        loop {
            let rows = self
                .journal
                .call("SELECT state, seconds, ends FROM guest_chat.outcome($1, $2)", &[&asked, &cookie])
                .await?;
            let Some(row) = rows.first() else { return Ok(Answer::Missing) };
            match row.try_get::<_, &str>("state").map_err(io::Error::other)? {
                "joined" => {
                    let remaining: i64 = row.try_get("seconds").map_err(io::Error::other)?;
                    let ends: String = row.try_get("ends").map_err(io::Error::other)?;
                    let cookie = set_cookie(&request.handle, session, u64::try_from(remaining).unwrap_or_default());
                    let body = serde_json::to_vec(&serde_json::json!({ "ends": ends }))?;
                    return Ok(Answer::Json { body, cookie: Some(cookie) });
                }
                "waiting" if Instant::now() < until => {
                    let _ = timeout(LOOK_AGAIN, rung(&mut rings, &asked)).await;
                }
                "waiting" => return Ok(Answer::Unavailable),
                _ => return Ok(Answer::Missing),
            }
        }
    }

    async fn leave(&self, request: &Request) -> io::Result<Answer> {
        let Some(session) = &request.session else { return Ok(Answer::Missing) };
        let visitor = &request.visitor;
        let cookie = digest(session.as_bytes());
        let visit = (request.handle.clone(), cookie.clone());
        if let Err(limited) = self.knock(request, &visit) {
            return Ok(limited);
        }
        let rows = self
            .journal
            .call(
                "SELECT guest_chat.leave($1, $2, $3, $4, $5) AS ended",
                &[&request.handle, &cookie, &visitor.origin, &visitor.door, &self.journal.build],
            )
            .await?;
        if !rows.first().and_then(|row| row.try_get::<_, bool>("ended").ok()).unwrap_or_default() {
            return Ok(Answer::Missing);
        }
        // The visit is over now, so what its cookie asks next is counted again.
        self.opened.borrow_mut().remove(&visit);
        let body = serde_json::to_vec(&serde_json::json!({ "ended": true }))?;
        Ok(Answer::Json { body, cookie: Some(set_cookie(&request.handle, "", 0)) })
    }
}

/// The cookie of the visit of a link, for so many seconds; none of them ends it.
fn set_cookie(handle: &str, value: &str, seconds: u64) -> String {
    format!("{}={value}; Max-Age={seconds}; Path=/; Secure; HttpOnly; SameSite=Strict", cookie_name(handle))
}

async fn reply(socket: &mut UnixStream, answer: Answer) -> io::Result<()> {
    let (status, retry) = match answer {
        Answer::Json { body, cookie } => {
            let cookie = cookie.map_or_else(String::new, |cookie| format!("Set-Cookie: {cookie}\r\n"));
            let head = format!(
                "HTTP/1.1 200 OK\r\nConnection: close\r\nContent-Type: application/json\r\n{cookie}\
                 Content-Length: {}\r\n\r\n",
                body.len()
            );
            timeout(Duration::from_secs(10), socket.write_all(head.as_bytes())).await??;
            return timeout(Duration::from_secs(10), socket.write_all(&body)).await?;
        }
        Answer::Gone { handle } => {
            let cookie = set_cookie(&handle, "", 0);
            let head =
                format!("HTTP/1.1 410 Gone\r\nConnection: close\r\nSet-Cookie: {cookie}\r\nContent-Length: 0\r\n\r\n");
            return timeout(Duration::from_secs(10), socket.write_all(head.as_bytes())).await?;
        }
        Answer::Missing => ("404 Not Found", None),
        Answer::Limited(seconds) => ("429 Too Many Requests", Some(seconds)),
        Answer::Unavailable => ("503 Service Unavailable", None),
    };
    write_head(socket, status, 0, retry).await
}

#[cfg(test)]
mod tests {
    use super::*;
    use artifact_viewer::request::Visitor;

    /// A program whose database does not answer, so a request that reaches it gets "unavailable".
    fn guests() -> Guests {
        Guests::new(Journal::new("127.0.0.1:1", "journal", "secret", "build".into()))
    }

    fn visitor() -> Visitor {
        Visitor { origin: "https://journal.example".into(), door: "direct".into(), client: None }
    }

    #[test]
    fn a_cookie_lasts_as_long_as_it_is_given_and_none_takes_it_away() {
        let kept = set_cookie("handle", "secret", 60);
        assert!(kept.ends_with("=secret; Max-Age=60; Path=/; Secure; HttpOnly; SameSite=Strict"));
        assert!(set_cookie("handle", "", 0).contains("=; Max-Age=0;"));
    }

    #[tokio::test]
    async fn a_join_without_a_cookie_finds_nothing() {
        let joining = Request {
            handle: "h".repeat(43),
            action: Action::Join { invite: "i".repeat(43), role: "read".into(), minutes: 60 },
            session: None,
            visitor: visitor(),
        };

        assert!(matches!(guests().answer(joining).await, Ok(Answer::Missing)));
    }

    /// A request to leave with a cookie that opens nothing yet.
    fn leaving(client: Option<&str>) -> Request {
        let visitor = Visitor { client: client.and_then(|client| client.parse().ok()), ..visitor() };
        Request { handle: "h".repeat(43), action: Action::Leave, session: Some("s".into()), visitor }
    }

    #[tokio::test]
    async fn a_stranger_who_spent_the_tries_keeps_no_other_visitor_out() {
        let guests = guests();
        let visit = (leaving(None).handle, "digest".to_owned());
        for last in 1..=20 {
            while guests.knock(&leaving(Some(&format!("192.0.2.{last}"))), &visit).is_ok() {}
        }

        assert!(matches!(guests.answer(leaving(Some("192.0.2.1"))).await, Ok(Answer::Limited(_))));
        assert!(!matches!(guests.answer(leaving(Some("198.51.100.7"))).await, Ok(Answer::Limited(_))));
        assert!(guests.attempt(&leaving(Some("198.51.100.8"))).is_ok());
    }

    #[tokio::test]
    async fn a_cookie_that_opened_before_is_never_counted() {
        let guests = guests();
        let request = leaving(None);
        let visit = (request.handle.clone(), digest(b"s"));
        guests.settle(None, &request, visit.clone(), true);
        while guests.knock(&request, &(visit.0.clone(), "other".to_owned())).is_ok() {}

        assert!(matches!(guests.knock(&request, &visit), Ok(None)));
    }
}
