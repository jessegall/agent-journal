//! Answers questions over a socket, one at a time, until nobody asked for a while.

use std::io::{self, Read, Write};
use std::os::unix::net::{UnixListener, UnixStream};
use std::time::Duration;

use rustix::event::{PollFd, PollFlags, Timespec, poll};
use rustix::io::Errno;

use crate::{Project, QUESTION_BYTES_MOST, answer};

/// How long one side of a connection waits for the other.
const PATIENCE: Duration = Duration::from_secs(5);

/// The most bytes before the question itself.
const HEAD_BYTES_MOST: usize = 8_192;

/// What stands between the head of a request and its body.
const HEAD_END: &[u8] = b"\r\n\r\n";

/// Answers each question that is posted to the socket, and returns once none came for so long.
pub fn serve(listener: &UnixListener, project: &Project, quiet: Duration) -> io::Result<()> {
    while is_asked(listener, quiet)? {
        // One that leaves halfway or asks nothing that can be read is no reason to stop.
        if let Ok((stream, _)) = listener.accept() {
            reply(stream, project).ok();
        }
    }

    Ok(())
}

fn is_asked(listener: &UnixListener, quiet: Duration) -> io::Result<bool> {
    let wait = Timespec::try_from(quiet).map_err(|_| io::Error::from(io::ErrorKind::InvalidInput))?;

    loop {
        match poll(&mut [PollFd::new(listener, PollFlags::IN)], Some(&wait)) {
            Ok(ready) => return Ok(ready > 0),
            Err(Errno::INTR) => {}
            Err(failure) => return Err(failure.into()),
        }
    }
}

fn reply(mut stream: UnixStream, project: &Project) -> io::Result<()> {
    stream.set_read_timeout(Some(PATIENCE))?;
    stream.set_write_timeout(Some(PATIENCE))?;

    let body = match question_in(&mut stream)? {
        Some(question) => serde_json::to_vec(&answer(project, &question))?,
        None => return stream.write_all(b"HTTP/1.1 400 Bad Request\r\nContent-Length: 0\r\nConnection: close\r\n\r\n"),
    };
    let head = format!(
        "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\nContent-Length: {}\r\nConnection: close\r\n\r\n",
        body.len()
    );

    stream.write_all(head.as_bytes())?;
    stream.write_all(&body)
}

/// The body of the request; none when it is no request this program answers.
fn question_in(stream: &mut UnixStream) -> io::Result<Option<Vec<u8>>> {
    let mut received = Vec::new();
    let mut piece = [0_u8; 2_048];

    loop {
        if let Some(end) = received.windows(HEAD_END.len()).position(|part| part == HEAD_END) {
            let (head, rest) = received.split_at(end + HEAD_END.len());
            let Some(length) = length_in(head) else { return Ok(None) };

            if rest.len() >= length {
                return Ok(rest.get(..length).map(<[u8]>::to_vec));
            }
        } else if received.len() > HEAD_BYTES_MOST {
            return Ok(None);
        }

        let count = stream.read(&mut piece)?;

        if count == 0 {
            return Ok(None);
        }

        received.extend_from_slice(piece.get(..count).unwrap_or_default());
    }
}

/// How many bytes the body of a posted request has; none when it says none, or more than a question has.
fn length_in(head: &[u8]) -> Option<usize> {
    let head = std::str::from_utf8(head).ok()?;
    let mut lines = head.split("\r\n");

    lines.next().filter(|line| line.starts_with("POST "))?;

    lines
        .filter_map(|line| line.split_once(':'))
        .find(|(name, _)| name.eq_ignore_ascii_case("content-length"))
        .and_then(|(_, value)| value.trim().parse().ok())
        .filter(|length| *length <= QUESTION_BYTES_MOST)
}
