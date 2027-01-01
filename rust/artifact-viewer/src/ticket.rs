use artifact_viewer::token::{digest, random};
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
    /// What the ticket is for; one of a kind opens no other.
    pub kind: Kind,
    /// Whether the secret was the preview key of a copy, not the one of a link.
    pub preview: bool,
}

/// What a ticket opens.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Kind {
    Screen,
    Comment,
    Play,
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

    pub fn consume(&mut self, now: Instant, ticket: &str, origin: &str, door: &str, kind: Kind) -> Option<Binding> {
        let (expires, binding) = self.entries.remove(&digest(ticket.as_bytes()))?;
        (expires > now && binding.origin == origin && binding.door == door && binding.kind == kind)
            .then_some(binding)
    }
}

#[cfg(test)]
impl Tickets {
    pub fn held(&self) -> usize {
        self.entries.len()
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use artifact_viewer::token::valid_token;

    fn binding() -> Binding {
        Binding {
            origin: "https://journal.example".into(),
            door: "direct".into(),
            link: digest(b"link"),
            generation: 1,
            release: "01abcdefghjkmnpqrstvwxyz01".into(),
            position: 2,
            password: None,
            kind: Kind::Screen,
            preview: false,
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
        assert_eq!(
            tickets.consume(now, &ticket, "https://journal.example", "direct", Kind::Screen).map(|b| b.position),
            Some(2)
        );
        assert!(tickets.consume(now, &ticket, "https://journal.example", "direct", Kind::Screen).is_none());
        let ticket = tickets.issue(now, binding())?.ok_or(io::ErrorKind::Other)?;
        let later = now + Duration::from_secs(30);
        assert!(tickets.consume(later, &ticket, "https://journal.example", "direct", Kind::Screen).is_none());
        let ticket = tickets.issue(now, binding())?.ok_or(io::ErrorKind::Other)?;
        assert!(tickets.consume(now, &ticket, "https://other.example", "direct", Kind::Screen).is_none());
        let ticket = tickets.issue(now, binding())?.ok_or(io::ErrorKind::Other)?;
        assert!(tickets.consume(now, &ticket, "https://journal.example", "direct", Kind::Comment).is_none());
        let for_comment = Binding { kind: Kind::Comment, ..binding() };
        let ticket = tickets.issue(now, for_comment)?.ok_or(io::ErrorKind::Other)?;
        assert!(tickets.consume(now, &ticket, "https://journal.example", "direct", Kind::Screen).is_none());
        let for_play = Binding { kind: Kind::Play, ..binding() };
        let ticket = tickets.issue(now, for_play.clone())?.ok_or(io::ErrorKind::Other)?;
        assert!(tickets.consume(now, &ticket, "https://journal.example", "direct", Kind::Screen).is_none());
        let ticket = tickets.issue(now, for_play.clone())?.ok_or(io::ErrorKind::Other)?;
        assert!(tickets.consume(now, &ticket, "https://journal.example", "direct", Kind::Comment).is_none());
        let ticket = tickets.issue(now, binding())?.ok_or(io::ErrorKind::Other)?;
        assert!(tickets.consume(now, &ticket, "https://journal.example", "direct", Kind::Play).is_none());
        let ticket = tickets.issue(now, for_play)?.ok_or(io::ErrorKind::Other)?;
        assert!(tickets.consume(now, &ticket, "https://journal.example", "direct", Kind::Play).is_some());
        Ok(())
    }
}
