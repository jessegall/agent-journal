use std::collections::BTreeMap;
use std::io;
use std::net::IpAddr;

use serde::Deserialize;
use tokio::io::{AsyncReadExt, BufReader};
use tokio::net::UnixStream;

use crate::ticket::valid_token;

pub enum Input {
    Open { secret: String, position: i32, password: Option<String> },
    InvalidOpen,
    Screen(String),
}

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
}

impl Request {
    pub async fn read(socket: &mut UnixStream) -> io::Result<Self> {
        let mut reader = BufReader::new(socket);
        let mut head = Vec::new();
        while !head.ends_with(b"\r\n\r\n") {
            if head.len() >= 8192 {
                return Err(invalid());
            }
            head.push(reader.read_u8().await?);
        }

        let text = std::str::from_utf8(&head).map_err(|_| invalid())?;
        let mut lines = text.split("\r\n");
        let path = lines.next().ok_or_else(invalid)?;
        let mut headers = BTreeMap::new();
        for line in lines.take_while(|line| !line.is_empty()) {
            let (name, value) = line.split_once(':').ok_or_else(invalid)?;
            let name = name.to_ascii_lowercase();
            if headers.insert(name, value.trim()).is_some() {
                return Err(invalid());
            }
        }
        let header = |name| headers.get(name).copied().unwrap_or_default();
        let host = header("journal-view-host");
        let door = header("journal-view-door");
        if !valid_host(host) || !matches!(door, "direct" | "tunnel") {
            return Err(invalid());
        }
        let origin = format!("https://{host}");
        let supplied_origin = header("origin");
        if header("sec-fetch-site") != "same-origin"
            || (supplied_origin != origin && supplied_origin != "null")
            || headers.contains_key("transfer-encoding")
        {
            return Err(invalid());
        }
        let length = header("content-length").parse::<usize>().map_err(|_| invalid())?;
        if !(1..=1024).contains(&length) {
            return Err(invalid());
        }

        let mut bytes = vec![0; length];
        reader.read_exact(&mut bytes).await?;
        let input = match (path, header("sec-fetch-mode"), header("sec-fetch-dest"), header("content-type")) {
            ("POST /view/open HTTP/1.1", "same-origin", "empty", "application/json")
                if header("journal-view-open") == "1" =>
            {
                match serde_json::from_slice::<OpenInput>(&bytes) {
                    Ok(OpenInput { secret, position, password })
                        if valid_token(&secret)
                            && (1..=60).contains(&position)
                            && password.as_deref().is_none_or(valid_key) =>
                    {
                        Input::Open { secret, position, password }
                    }
                    _ => Input::InvalidOpen,
                }
            }
            ("POST /view/screen HTTP/1.1", "navigate", "iframe", "application/x-www-form-urlencoded") => {
                let form = std::str::from_utf8(&bytes).map_err(|_| invalid())?;
                let ticket = form.strip_prefix("ticket=").filter(|ticket| valid_token(ticket)).ok_or_else(invalid)?;
                Input::Screen(ticket.to_owned())
            }
            _ => return Err(invalid()),
        };
        Ok(Self { origin, door: door.to_owned(), client: header("journal-view-client").parse().ok(), input })
    }
}

/// Whether the words are the key a password gives: 64 hexadecimal digits.
fn valid_key(key: &str) -> bool {
    key.len() == 64 && key.bytes().all(|byte| byte.is_ascii_digit() || (b'a'..=b'f').contains(&byte))
}

fn valid_host(host: &str) -> bool {
    host.len() <= 253
        && host.contains('.')
        && host.rsplit('.').next().is_some_and(|last| last.bytes().any(|byte| byte.is_ascii_lowercase()))
        && host.split('.').all(|label| {
            !label.is_empty()
                && label.len() <= 63
                && !label.starts_with('-')
                && !label.ends_with('-')
                && label.bytes().all(|byte| byte.is_ascii_lowercase() || byte.is_ascii_digit() || byte == b'-')
        })
}

fn invalid() -> io::Error {
    io::ErrorKind::InvalidData.into()
}

#[cfg(test)]
mod tests {
    use super::*;
    use tokio::io::AsyncWriteExt;

    #[tokio::test]
    async fn both_posts_require_same_origin_fetch_metadata_and_their_own_input() -> io::Result<()> {
        let token = crate::ticket::random()?;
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
