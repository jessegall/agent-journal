//! The files beside the key: the journal it serves, the numbers of its events and what never goes back.

use std::path::PathBuf;

use seal::Versions;
use serde::{Deserialize, Serialize};
use wire::{Digest, MeetingId, OwnerId, Timestamp, Version};

use crate::Refused;

/// The user whose line this machine came with, kept beside the journal. A yes that names another one is not taken.
#[derive(Clone, Debug, Deserialize, Serialize)]
#[serde(deny_unknown_fields)]
pub struct Owner {
    /// The id the yes has to name.
    pub id: OwnerId,
    /// The name to show; empty when the line gave none.
    pub name: String,
}

impl Owner {
    /// The file it is kept in.
    pub const FILE: &'static str = "owner.json";

    /// The most letters of a name that are kept.
    const MOST_NAME_LETTERS: usize = 200;

    /// The owner a line names; none for an id the journal cannot have given. What would steer a terminal is left out of
    /// the name.
    pub fn of(id: String, name: &str) -> Option<Self> {
        let shown = name.chars().filter(|letter| !letter.is_control()).take(Self::MOST_NAME_LETTERS);

        Some(Self { id: OwnerId::try_from(id).ok()?, name: shown.collect::<String>().trim().to_owned() })
    }
}

/// The one journal this machine serves, written once that journal's yes is here.
#[derive(Clone, Debug, Deserialize, Serialize)]
#[serde(deny_unknown_fields)]
pub struct Journal {
    /// Where the machine connects to.
    pub address: String,
    /// The pin of the port on the own network; none at an https address.
    pub pin: Option<String>,
    /// The digest of the journal's key.
    pub journal_key: Digest,
    /// The public half of the order key, in base64.
    pub order_key: String,
    /// The line this machine first came with.
    pub meeting: MeetingId,
    /// The signed yes as it came; none before it.
    pub yes: Option<String>,
    /// The socket Docker listens on; none when there is no Docker.
    pub docker: Option<PathBuf>,
}

impl Journal {
    /// The file it is kept in.
    pub const FILE: &'static str = "journal.json";

    /// The name of the address, without its scheme and path.
    pub fn host(&self) -> &str {
        let rest = self.address.split_once("://").map_or(self.address.as_str(), |(_, rest)| rest);

        rest.split('/').next().unwrap_or(rest)
    }
}

/// What this machine knows of its orders. Before there are runs: the number of its last event.
#[derive(Clone, Copy, Debug, Default, Deserialize, Serialize)]
#[serde(deny_unknown_fields)]
pub struct Ledger {
    /// The number of the last event.
    pub events: u64,
}

impl Ledger {
    /// The file it is kept in.
    pub const FILE: &'static str = "ledger.json";
}

/// The highest numbers seen, which never go back. Every next program takes them over, so a field it does not know is
/// left aside.
#[derive(Clone, Copy, Debug, Default, Deserialize, Serialize)]
#[serde(default)]
pub struct Highest {
    /// The newest time the journal signed something at.
    pub signed_at: Timestamp,
    /// The versions of the keys of the seal.
    pub keys: Versions,
    /// The version of the newest program that ran.
    pub program: Option<Version>,
    /// The lowest version a list still allowed.
    pub lowest: Option<Version>,
}

impl Highest {
    /// The file it is kept in.
    pub const FILE: &'static str = "highest.json";
}

/// What became of the last newer program.
#[derive(Clone, Copy, Debug, Default, Deserialize, Serialize)]
#[serde(default)]
pub struct Update {
    /// Why it was refused; none when it was not.
    pub refused: Option<Refused>,
}

impl Update {
    /// The file it is kept in.
    pub const FILE: &'static str = "update.json";
}
