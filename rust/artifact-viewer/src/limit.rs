//! How many attempts each visitor and all visitors get in one minute.

use std::collections::HashMap;
use std::net::IpAddr;

/// The attempts counted in the running minute.
pub struct Failures {
    clients: HashMap<Option<IpAddr>, u16>,
    links: HashMap<String, u16>,
    minute: u64,
    total: u16,
    per_client: u16,
    in_all: u16,
}

impl Failures {
    /// A budget of so many attempts a minute for one visitor, and so many for all.
    pub fn new(per_client: u16, in_all: u16) -> Self {
        Self { clients: HashMap::new(), links: HashMap::new(), minute: 0, total: 0, per_client, in_all }
    }

    /// Counts an attempt, or refuses it when either budget is spent.
    pub fn admit(&mut self, now: u64, client: Option<IpAddr>) -> bool {
        let minute = now / 60;
        if self.minute != minute {
            self.minute = minute;
            self.total = 0;
            self.clients.clear();
            self.links.clear();
        }
        if self.total >= self.in_all || self.clients.get(&client).copied().unwrap_or_default() >= self.per_client {
            return false;
        }
        self.total += 1;
        *self.clients.entry(client).or_default() += 1;
        true
    }

    /// Counts an attempt on a link, or refuses it when a budget or that of the link is spent.
    pub fn admit_on_link(&mut self, now: u64, client: Option<IpAddr>, link: &str, most_on_a_link: u16) -> bool {
        let taken = self.links.get(link).copied().unwrap_or_default();
        if (self.minute == now / 60 && taken >= most_on_a_link) || !self.admit(now, client) {
            return false;
        }
        *self.links.entry(link.to_owned()).or_default() += 1;
        true
    }

    /// Gives back an attempt that turned out to be no failure.
    pub fn refund(&mut self, started_at: u64, client: Option<IpAddr>) {
        if self.minute != started_at / 60 {
            return;
        }
        if let Some(count) = self.clients.get_mut(&client) {
            *count -= 1;
            self.total -= 1;
            if *count == 0 {
                self.clients.remove(&client);
            }
        }
    }
}
