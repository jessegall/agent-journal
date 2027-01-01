//! The five requests of the page of a guest, and nothing that differs from them.

use std::io;

use artifact_viewer::request::{Head, Visitor, body_length, invalid};
use artifact_viewer::token::valid_token;
use serde::Deserialize;
use serde::de::DeserializeOwned;
use tokio::io::{AsyncRead, AsyncReadExt, BufReader};

const LONGEST_BODY: usize = 1024;
const DURATIONS: [i32; 4] = [60, 1440, 10080, 43200];

pub enum Action {
    Prepare { invite: String },
    Join { invite: String, role: String, minutes: i32 },
    Leave,
    Watch,
    Older { before: i64 },
}

pub struct Request {
    pub visitor: Visitor,
    pub handle: String,
    /// The secret of the cookie of this link, when the browser holds one.
    pub session: Option<String>,
    pub action: Action,
}

#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
struct Prepare {
    handle: String,
    invite: String,
}

#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
struct Join {
    handle: String,
    invite: String,
    role: String,
    minutes: i32,
}

#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
struct Named {
    handle: String,
}

#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
struct Older {
    handle: String,
    before: i64,
}

/// The name of the cookie that holds the visit of the link.
pub fn cookie_name(handle: &str) -> String {
    format!("__Host-Guest-{handle}")
}

impl Request {
    pub async fn read(socket: &mut (impl AsyncRead + Unpin)) -> io::Result<Self> {
        let mut reader = BufReader::new(socket);
        let head = Head::read(&mut reader).await?;
        let headers = head.headers()?;
        let visitor = Visitor::of(&headers)?;
        let header = |name| headers.get(name).copied().unwrap_or_default();
        if header("sec-fetch-mode") != "same-origin"
            || header("sec-fetch-dest") != "empty"
            || header("content-type") != "application/json"
            || header("journal-guest") != "1"
        {
            return Err(invalid());
        }
        let mut body = vec![0; body_length(&headers, LONGEST_BODY)?];
        reader.read_exact(&mut body).await?;

        let (handle, action) = match head.line() {
            "POST /guest/prepare HTTP/1.1" => {
                let Prepare { handle, invite } = input(&body)?;
                (handle, Action::Prepare { invite: secret(invite)? })
            }
            "POST /guest/join HTTP/1.1" => {
                let Join { handle, invite, role, minutes } = input(&body)?;
                // A guest reads along; writing is not offered yet.
                if role != "read" || !DURATIONS.contains(&minutes) {
                    return Err(invalid());
                }
                (handle, Action::Join { invite: secret(invite)?, role, minutes })
            }
            "POST /guest/leave HTTP/1.1" => (input::<Named>(&body)?.handle, Action::Leave),
            "POST /guest/watch HTTP/1.1" => (input::<Named>(&body)?.handle, Action::Watch),
            "POST /guest/older HTTP/1.1" => {
                let Older { handle, before } = input(&body)?;
                (handle, Action::Older { before })
            }
            _ => return Err(invalid()),
        };
        let handle = secret(handle)?;
        let session = cookie(header("cookie"), &cookie_name(&handle));
        Ok(Self { visitor, handle, session, action })
    }
}

fn input<T: DeserializeOwned>(body: &[u8]) -> io::Result<T> {
    serde_json::from_slice(body).map_err(|_| invalid())
}

fn secret(text: String) -> io::Result<String> {
    if valid_token(&text) { Ok(text) } else { Err(invalid()) }
}

/// The secret in the cookie of the name, when the header holds exactly one that is written as a secret.
fn cookie(header: &str, name: &str) -> Option<String> {
    let mut found = header.split(';').filter_map(|pair| {
        let (key, value) = pair.trim().split_once('=')?;
        (key == name).then_some(value)
    });
    let value = found.next().filter(|value| valid_token(value))?;
    found.next().is_none().then(|| value.to_owned())
}

#[cfg(test)]
mod tests {
    use super::*;
    use artifact_viewer::token::random;

    fn request(path: &str, body: &str, extra: &str) -> String {
        format!(
            "POST /guest/{path} HTTP/1.1\r\nJournal-View-Host: journal.example\r\nJournal-View-Door: tunnel\r\n\
             Journal-Guest: 1\r\nOrigin: https://journal.example\r\nSec-Fetch-Site: same-origin\r\n\
             Sec-Fetch-Mode: same-origin\r\nSec-Fetch-Dest: empty\r\nContent-Type: application/json\r\n\
             {extra}Content-Length: {}\r\n\r\n{body}",
            body.len()
        )
    }

    #[tokio::test]
    async fn the_cookie_of_the_named_link_is_the_only_one_that_counts() -> io::Result<()> {
        let (handle, session, other) = (random()?, random()?, random()?);
        let cookies = format!("Cookie: ;__Host-Guest-{other}={other}; __Host-Guest-{handle}={session};\r\n");
        let text = request("watch", &format!(r#"{{"handle":"{handle}"}}"#), &cookies);

        let read = Request::read(&mut text.as_bytes()).await?;

        assert_eq!(read.session.as_deref(), Some(session.as_str()));
        Ok(())
    }

    #[tokio::test]
    async fn a_name_a_writing_role_or_an_unoffered_time_is_refused() -> io::Result<()> {
        let token = random()?;
        for rest in [
            r#""role":"read","minutes":60"#,
            r#""role":"write","minutes":60"#,
            r#""role":"read","minutes":61"#,
            r#""role":"read","minutes":60,"name":"Jo""#,
        ] {
            let body = format!(r#"{{"handle":"{token}","invite":"{token}",{rest}}}"#);
            let read = Request::read(&mut request("join", &body, "").as_bytes()).await;
            assert_eq!(read.is_ok(), rest == r#""role":"read","minutes":60"#, "{rest}");
        }
        Ok(())
    }
}
