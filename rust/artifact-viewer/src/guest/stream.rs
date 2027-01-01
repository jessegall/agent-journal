//! What a guest reads: the newest lines and every change to them, and older lines on request.

use std::io;
use std::time::Duration;

use artifact_viewer::token::{digest, random};
use serde_json::{Value, json};
use tokio::io::{AsyncReadExt, AsyncWriteExt};
use tokio::net::UnixStream;
use tokio::time::{Instant, timeout};

use crate::bell::rung;
use crate::input::{Action, Request};
use crate::journal::{Journal, Watched};
use crate::{Answer, Guests, reply};

/// How long a stream stays quiet before it looks again and says it still stands.
const HEARTBEAT: Duration = Duration::from_secs(15);

/// How long writing one frame takes at most.
const WRITE_WAIT: Duration = Duration::from_secs(10);

const WATCH: &str = "SELECT state, visit, view, role, ends, joined, seconds, agent, working \
                     FROM guest_chat.watch($1, $2, $3, $4, $5, $6, $7)";

const LINES: &str = "SELECT position, sent, name, body FROM guest_chat.lines($1, $2, $3, $4, $5, $6)";

/// One open stream of a visit.
struct Stream<'request> {
    request: &'request Request,
    session: String,
    tab: String,
}

impl Guests {
    async fn watched(&self, stream: &Stream<'_>, claim: bool) -> io::Result<Option<Watched>> {
        let visitor = &stream.request.visitor;
        let rows = self
            .journal
            .call(
                WATCH,
                &[
                    &stream.request.handle,
                    &stream.session,
                    &visitor.origin,
                    &visitor.door,
                    &self.journal.build,
                    &stream.tab,
                    &claim,
                ],
            )
            .await?;
        rows.first().map(Journal::watched).transpose()
    }

    async fn lines(&self, request: &Request, session: &str, before: Option<i64>) -> io::Result<Vec<Value>> {
        let visitor = &request.visitor;
        let rows = self
            .journal
            .call(LINES, &[&request.handle, &session, &visitor.origin, &visitor.door, &self.journal.build, &before])
            .await?;
        rows.iter()
            .map(|row| {
                let line = Journal::line(row)?;
                Ok(json!({ "at": line.position, "time": line.sent, "name": line.name, "text": line.text }))
            })
            .collect()
    }

    pub async fn older(&self, request: &Request, before: i64) -> io::Result<Answer> {
        let Some(session) = &request.session else { return Ok(Answer::Missing) };
        let cookie = digest(session.as_bytes());
        let visit = (request.handle.clone(), cookie.clone());
        let started = match self.knock(request, &visit) {
            Ok(started) => started,
            Err(limited) => return Ok(limited),
        };
        let lines = self.lines(request, &cookie, Some(before)).await;
        // No line at all is what a cookie that opens nothing gets, so it stays counted.
        match &lines {
            Ok(lines) if lines.is_empty() => {
                self.opened.borrow_mut().remove(&visit);
            }
            found => self.settle(started, request, visit, found.is_ok()),
        }
        let lines = lines?;
        let body = serde_json::to_vec(&json!({ "lines": lines }))?;
        Ok(Answer::Json { body, cookie: None })
    }

    /// Streams the visit for as long as it stands and the page stays connected.
    pub async fn watch(&self, socket: &mut UnixStream, request: Request) -> io::Result<()> {
        debug_assert!(matches!(request.action, Action::Watch));
        let Some(session) = &request.session else { return reply(socket, Answer::Missing).await };
        let stream = Stream { session: digest(session.as_bytes()), tab: random()?, request: &request };
        let mut rings = self.bell.hear();
        let visit = (request.handle.clone(), stream.session.clone());
        let started = match self.knock(&request, &visit) {
            Ok(started) => started,
            Err(limited) => return reply(socket, limited).await,
        };
        let found = self.watched(&stream, true).await;
        // A cookie that opens nothing, or whose visit is over, stays counted.
        let is_over = match &found {
            Ok(Some(watched)) => watched.state == "ended",
            Ok(None) => true,
            Err(_) => false,
        };
        if is_over {
            self.opened.borrow_mut().remove(&visit);
        } else {
            self.settle(started, &request, visit, found.is_ok());
        }
        let watched = match found {
            Ok(Some(watched)) => watched,
            Ok(None) => return reply(socket, Answer::Missing).await,
            Err(_) => return reply(socket, Answer::Unavailable).await,
        };
        match watched.state.as_str() {
            "open" => {}
            "ended" => return reply(socket, Answer::Gone { handle: request.handle.clone() }).await,
            _ => return reply(socket, Answer::Unavailable).await,
        }

        let head = "HTTP/1.1 200 OK\r\nConnection: close\r\nContent-Type: application/x-ndjson\r\n\r\n";
        timeout(WRITE_WAIT, socket.write_all(head.as_bytes())).await??;
        let followed = self.follow(socket, &stream, watched, &mut rings).await;
        let _ = self
            .journal
            .call("SELECT guest_chat.away($1, $2, $3)", &[&request.handle, &stream.session, &stream.tab])
            .await;
        followed
    }

    async fn follow(
        &self,
        socket: &mut UnixStream,
        stream: &Stream<'_>,
        mut watched: Watched,
        rings: &mut tokio::sync::broadcast::Receiver<String>,
    ) -> io::Result<()> {
        let visit = watched.visit.clone().unwrap_or_default();
        let mut sent = String::new();
        loop {
            if let Some(state) = ending(&watched.state) {
                return send(socket, &json!({ "state": state }).to_string()).await;
            }
            let lines = self.lines(stream.request, &stream.session, None).await?;
            let frame = json!({
                "state": "open",
                "view": watched.view,
                "role": watched.role,
                "ends": watched.ends,
                "joined": watched.joined,
                "agent": watched.agent,
                "working": watched.working,
                "lines": lines,
            })
            .to_string();
            if frame != sent {
                send(socket, &frame).await?;
                sent = frame;
            }

            // The visit ends at its time, whether or not anything rings.
            let left = Duration::from_secs(u64::try_from(watched.seconds).unwrap_or_default());
            let looks = Instant::now() + HEARTBEAT.min(left);
            let mut gone = [0; 1];
            tokio::select! {
                () = rung(rings, &visit) => {}
                () = tokio::time::sleep_until(looks) => send(socket, "").await?,
                // The page sends nothing more, so a read ends only when it is gone.
                _ = socket.read(&mut gone) => return Ok(()),
            }
            watched = self.watched(stream, false).await?.ok_or(io::ErrorKind::NotFound)?;
        }
    }
}

/// The last thing a stream says of a visit in this state; none while it stays open.
fn ending(state: &str) -> Option<&'static str> {
    match state {
        "open" => None,
        "ended" => Some("ended"),
        "replaced" => Some("replaced"),
        _ => Some("paused"),
    }
}

async fn send(socket: &mut UnixStream, frame: &str) -> io::Result<()> {
    timeout(WRITE_WAIT, socket.write_all(format!("{frame}\n").as_bytes())).await?
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn only_an_open_visit_goes_on_and_any_other_state_says_why_it_ends() {
        assert_eq!(ending("open"), None);
        assert_eq!(ending("ended"), Some("ended"));
        assert_eq!(ending("replaced"), Some("replaced"));
        assert_eq!(ending("waiting"), Some("paused"));
    }
}
