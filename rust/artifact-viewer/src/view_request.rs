use std::io;
use std::net::IpAddr;

use serde::Deserialize;
use tokio::io::{AsyncReadExt, BufReader};
use tokio::net::UnixStream;

use artifact_viewer::request::{Head, Visitor, body_length, invalid};
use artifact_viewer::token::valid_token;

pub enum Input {
    Open { secret: String, position: i32, password: Option<String>, comment: bool },
    InvalidOpen,
    Screen(String),
    Comment { ticket: String, name: String, text: String },
}

/// The largest request: one that carries a comment.
const COMMENT_LIMIT: usize = 8192;
const REQUEST_LIMIT: usize = 1024;

pub struct Request {
    pub origin: String,
    pub door: String,
    pub client: Option<IpAddr>,
    pub input: Input,
}

#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
struct OpenInput {
    secret: String,
    position: i32,
    #[serde(default)]
    password: Option<String>,
    #[serde(default)]
    comment: bool,
}

#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
struct CommentInput {
    ticket: String,
    name: String,
    text: String,
}

impl Request {
    pub async fn read(socket: &mut UnixStream) -> io::Result<Self> {
        let mut reader = BufReader::new(socket);
        let head = Head::read(&mut reader).await?;
        let headers = head.headers()?;
        let visitor = Visitor::of(&headers)?;
        let header = |name| headers.get(name).copied().unwrap_or_default();
        let limit = if head.line() == "POST /view/comment HTTP/1.1" { COMMENT_LIMIT } else { REQUEST_LIMIT };
        let length = body_length(&headers, limit)?;

        let mut bytes = vec![0; length];
        reader.read_exact(&mut bytes).await?;
        let input = match (head.line(), header("sec-fetch-mode"), header("sec-fetch-dest"), header("content-type")) {
            ("POST /view/open HTTP/1.1", "same-origin", "empty", "application/json")
                if header("journal-view-open") == "1" =>
            {
                match serde_json::from_slice::<OpenInput>(&bytes) {
                    Ok(OpenInput { secret, position, password, comment })
                        if valid_token(&secret)
                            && (1..=60).contains(&position)
                            && password.as_deref().is_none_or(valid_key) =>
                    {
                        Input::Open { secret, position, password, comment }
                    }
                    _ => Input::InvalidOpen,
                }
            }
            ("POST /view/comment HTTP/1.1", "same-origin", "empty", "application/json")
                if header("journal-view-open") == "1" =>
            {
                let CommentInput { ticket, name, text } = serde_json::from_slice(&bytes).map_err(|_| invalid())?;
                if !valid_token(&ticket) {
                    return Err(invalid());
                }
                Input::Comment { ticket, name, text }
            }
            ("POST /view/screen HTTP/1.1", "navigate", "iframe", "application/x-www-form-urlencoded") => {
                let form = std::str::from_utf8(&bytes).map_err(|_| invalid())?;
                let ticket = form.strip_prefix("ticket=").filter(|ticket| valid_token(ticket)).ok_or_else(invalid)?;
                Input::Screen(ticket.to_owned())
            }
            _ => return Err(invalid()),
        };
        Ok(Self { origin: visitor.origin, door: visitor.door, client: visitor.client, input })
    }
}

/// Whether the words are the key a password gives: 64 hexadecimal digits.
fn valid_key(key: &str) -> bool {
    key.len() == 64 && key.bytes().all(|byte| byte.is_ascii_digit() || (b'a'..=b'f').contains(&byte))
}

#[cfg(test)]
mod tests {
    use super::*;
    use tokio::io::AsyncWriteExt;

    #[tokio::test]
    async fn both_posts_require_same_origin_fetch_metadata_and_their_own_input() -> io::Result<()> {
        let token = artifact_viewer::token::random()?;
        let json = format!(r#"{{"secret":"{token}","position":1}}"#);
        let form = format!("ticket={token}");
        for (path, mode, destination, kind, body) in [
            ("open", "same-origin", "empty", "application/json", json),
            ("screen", "navigate", "iframe", "application/x-www-form-urlencoded", form),
        ] {
            for site in [Some("same-origin"), Some("same-site"), Some("cross-site"), None] {
                for origin in [Some("https://journal.example"), Some("null"), Some("https://other.example"), None] {
                    let (mut client, mut viewer) = UnixStream::pair()?;
                    let mut request = format!(
                        "POST /view/{path} HTTP/1.1\r\nJournal-View-Host: journal.example\r\nJournal-View-Door: direct\r\n\
                         Journal-View-Open: 1\r\nSec-Fetch-Mode: {mode}\r\nSec-Fetch-Dest: {destination}\r\n\
                         Content-Type: {kind}\r\nContent-Length: {}\r\n",
                        body.len(),
                    );
                    if let Some(site) = site {
                        request.push_str(&format!("Sec-Fetch-Site: {site}\r\n"));
                    }
                    if let Some(origin) = origin {
                        request.push_str(&format!("Origin: {origin}\r\n"));
                    }
                    request.push_str("\r\n");
                    request.push_str(&body);
                    client.write_all(request.as_bytes()).await?;
                    let expected =
                        site == Some("same-origin") && matches!(origin, Some("https://journal.example" | "null"));
                    assert_eq!(Request::read(&mut viewer).await.is_ok(), expected);
                }
            }
        }
        Ok(())
    }
}
