use base64::{Engine, engine::general_purpose::URL_SAFE_NO_PAD};
use sha2::{Digest, Sha256};
use std::collections::HashMap;
use std::io;
use std::time::{Duration, Instant};

#[derive(Clone)]
pub struct Binding {
    pub origin: String,
    pub door: String,
    pub link: String,
    pub generation: i64,
    pub release: String,
    pub position: i32,
    /// What the password given with the open gives; none without one.
    pub password: Option<String>,
}

#[derive(Default)]
pub struct Tickets {
    entries: HashMap<String, (Instant, Binding)>,
}

impl Tickets {
    pub fn issue(&mut self, now: Instant, binding: Binding) -> io::Result<Option<String>> {
        self.entries.retain(|_, (expires, _)| *expires > now);
        let of_release = self.entries.values().filter(|(_, held)| held.release == binding.release).count();
        if self.entries.len() >= 512 || of_release >= 64 {
            return Ok(None);
        }

        let ticket = random()?;
        self.entries.insert(digest(ticket.as_bytes()), (now + Duration::from_secs(30), binding));
        Ok(Some(ticket))
    }

    pub fn consume(&mut self, now: Instant, ticket: &str, origin: &str, door: &str) -> Option<Binding> {
        let (expires, binding) = self.entries.remove(&digest(ticket.as_bytes()))?;
        (expires > now && binding.origin == origin && binding.door == door).then_some(binding)
    }
}

#[cfg(test)]
impl Tickets {
    pub fn held(&self) -> usize {
        self.entries.len()
    }
}

pub fn random() -> io::Result<String> {
    let mut bytes = [0; 32];
    getrandom::fill(&mut bytes).map_err(|_| io::Error::other("randomness unavailable"))?;
    Ok(URL_SAFE_NO_PAD.encode(bytes))
}

/// How many characters a secret or a ticket has.
pub const TOKEN_LENGTH: usize = 43;

pub fn valid_token(token: &str) -> bool {
    token.len() == TOKEN_LENGTH && URL_SAFE_NO_PAD.decode(token).is_ok_and(|bytes| bytes.len() == 32)
}

pub fn digest(bytes: &[u8]) -> String {
    Sha256::digest(bytes).iter().map(|byte| format!("{byte:02x}")).collect()
}

#[cfg(test)]
mod tests {
    use super::*;

    fn binding() -> Binding {
        Binding {
            origin: "https://journal.example".into(),
            door: "direct".into(),
            link: digest(b"link"),
            generation: 1,
            release: "01abcdefghjkmnpqrstvwxyz01".into(),
            position: 2,
            password: None,
        }
    }

    #[test]
    fn a_release_holds_at_most_sixty_four_tickets() -> io::Result<()> {
        let mut tickets = Tickets::default();
        let now = Instant::now();
        for _ in 0..64 {
            assert!(tickets.issue(now, binding())?.is_some());
        }
        assert!(tickets.issue(now, binding())?.is_none());
        let other = Binding { release: "01abcdefghjkmnpqrstvwxyz02".into(), ..binding() };
        assert!(tickets.issue(now, other)?.is_some());
        Ok(())
    }

    #[test]
    fn tickets_are_single_use_and_expire() -> io::Result<()> {
        let mut tickets = Tickets::default();
        let now = Instant::now();
        let ticket = tickets.issue(now, binding())?.ok_or(io::ErrorKind::Other)?;
        assert!(valid_token(&ticket));
        assert_eq!(tickets.consume(now, &ticket, "https://journal.example", "direct").map(|b| b.position), Some(2));
        assert!(tickets.consume(now, &ticket, "https://journal.example", "direct").is_none());
        let ticket = tickets.issue(now, binding())?.ok_or(io::ErrorKind::Other)?;
        let later = now + Duration::from_secs(30);
        assert!(tickets.consume(later, &ticket, "https://journal.example", "direct").is_none());
        let ticket = tickets.issue(now, binding())?.ok_or(io::ErrorKind::Other)?;
        assert!(tickets.consume(now, &ticket, "https://other.example", "direct").is_none());
        Ok(())
    }
}
