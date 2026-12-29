//! All that PHP tells of the machines, whole each time.

use serde::Deserialize;
use wire::{Digest, MachineId, MeetingId, Timestamp};

/// What is true of the machines of the journal at one revision.
#[derive(Clone, Default, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct State {
    /// Goes up with each change.
    pub revision: u64,
    /// Which doors the journal opens.
    pub doors: Doors,
    /// The machines it knows.
    pub machines: Vec<Machine>,
    /// The lines that wait for a machine.
    pub lines: Vec<Line>,
    /// The secret half of the journal's key as PEM, which only the answer to a question of this service holds.
    #[serde(default)]
    pub journal_key: Option<String>,
}

/// The two doors a machine can come through.
#[derive(Clone, Default, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Doors {
    /// The name a request has to give at the https address; none while that door is closed.
    pub front: Option<String>,
    /// Whether the door of the own network is open.
    pub network: bool,
}

/// A machine that may run processes.
#[derive(Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Machine {
    /// The id the journal gave it.
    pub id: MachineId,
    /// The digest of its public key.
    pub key: Digest,
    /// The first event PHP has not stored.
    pub events_from: u64,
    /// Whether PHP holds it for connected.
    pub is_online: bool,
}

/// A line that was copied and waits for its machine.
#[derive(Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Line {
    /// The number of the line.
    pub meeting: MeetingId,
    /// The digest of its code.
    pub code: Digest,
    /// When it ends.
    pub until: Timestamp,
}

impl State {
    /// The machine that has this key.
    pub fn machine_of(&self, key: &Digest) -> Option<&Machine> {
        self.machines.iter().find(|machine| machine.key == *key)
    }

    /// The line of this code that has not ended.
    pub fn line_of(&self, code: &str, now: Timestamp) -> Option<&Line> {
        let code = Digest::of(code.as_bytes());

        self.lines.iter().find(|line| line.code == code && line.until > now)
    }

    /// The line of this meeting that has not ended.
    pub fn line_at(&self, meeting: &MeetingId, now: Timestamp) -> Option<&Line> {
        self.lines.iter().find(|line| line.meeting == *meeting && line.until > now)
    }

    /// Whether any line waits.
    pub fn has_open_line(&self, now: Timestamp) -> bool {
        self.lines.iter().any(|line| line.until > now)
    }
}
