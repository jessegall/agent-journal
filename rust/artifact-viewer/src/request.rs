//! The head of a request as the front door passes it on, and what it says of the visitor.

use std::collections::BTreeMap;
use std::io;
use std::net::{IpAddr, Ipv6Addr};

use tokio::io::{AsyncRead, AsyncReadExt};

const LONGEST_HEAD: usize = 8192;

/// The first line and the headers of a request.
pub struct Head {
    text: String,
}

/// The address a request came to, the door it came through and the visitor behind it.
pub struct Visitor {
    /// The address with its scheme, such as `https://journal.example`.
    pub origin: String,
    /// The door: `direct` or `tunnel`.
    pub door: String,
    /// The address of the visitor, when the door knows it.
    pub client: Option<IpAddr>,
}

impl Head {
    /// Reads up to the empty line that ends the head, and no further.
    pub async fn read(reader: &mut (impl AsyncRead + Unpin)) -> io::Result<Self> {
        let mut head = Vec::new();
        while !head.ends_with(b"\r\n\r\n") {
            if head.len() >= LONGEST_HEAD {
                return Err(invalid());
            }
            head.push(reader.read_u8().await?);
        }
        Ok(Self { text: String::from_utf8(head).map_err(|_| invalid())? })
    }

    /// The first line, such as `POST /view/open HTTP/1.1`.
    pub fn line(&self) -> &str {
        self.text.split("\r\n").next().unwrap_or_default()
    }

    /// The headers by their name in lower case; a header given twice is refused.
    pub fn headers(&self) -> io::Result<BTreeMap<String, &str>> {
        let mut headers = BTreeMap::new();
        for line in self.text.split("\r\n").skip(1).take_while(|line| !line.is_empty()) {
            let (name, value) = line.split_once(':').ok_or_else(invalid)?;
            if headers.insert(name.to_ascii_lowercase(), value.trim()).is_some() {
                return Err(invalid());
            }
        }
        Ok(headers)
    }
}

impl Visitor {
    /// The visitor of a request to a named address over HTTPS, sent by a page of that address, its body not in parts.
    pub fn of(headers: &BTreeMap<String, &str>) -> io::Result<Self> {
        let header = |name| headers.get(name).copied().unwrap_or_default();
        let host = header("journal-view-host");
        let door = header("journal-view-door");
        if !valid_host(host) || !matches!(door, "direct" | "tunnel") {
            return Err(invalid());
        }
        let origin = format!("https://{host}");
        let supplied = header("origin");
        if header("sec-fetch-site") != "same-origin"
            || (supplied != origin && supplied != "null")
            || headers.contains_key("transfer-encoding")
        {
            return Err(invalid());
        }
        Ok(Self { origin, door: door.to_owned(), client: header("journal-view-client").parse().ok().map(network_of) })
    }
}

/// The address a visitor is counted by: an IPv6 line holds a great many, so all under its first 64 bits count as one.
fn network_of(address: IpAddr) -> IpAddr {
    match address.to_canonical() {
        IpAddr::V6(line) => IpAddr::V6(Ipv6Addr::from_bits(line.to_bits() & (u128::MAX << 64))),
        v4 => v4,
    }
}

/// The length the headers give for the body, when it is between one byte and the most.
pub fn body_length(headers: &BTreeMap<String, &str>, most: usize) -> io::Result<usize> {
    let length = headers.get("content-length").copied().unwrap_or_default().parse::<usize>().map_err(|_| invalid())?;
    if !(1..=most).contains(&length) {
        return Err(invalid());
    }
    Ok(length)
}

/// The fault of a request that is not written as it has to be.
pub fn invalid() -> io::Error {
    io::ErrorKind::InvalidData.into()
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

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn the_addresses_of_one_line_count_as_one_visitor() -> Result<(), std::net::AddrParseError> {
        let of = |address: &str| address.parse::<IpAddr>().map(network_of);

        assert_eq!(of("2001:db8:1:2:aaaa::1")?, of("2001:db8:1:2::ffff")?);
        assert_ne!(of("2001:db8:1:2::1")?, of("2001:db8:1:3::1")?);
        assert_ne!(of("192.0.2.1")?, of("192.0.2.2")?);
        assert_eq!(of("::ffff:192.0.2.1")?, of("192.0.2.1")?);

        Ok(())
    }
}
