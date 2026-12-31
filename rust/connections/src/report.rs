//! What the service tells PHP, one at a time.

use serde::Serialize;
use wire::{Event, Hello, MachineId, MeetingId, Timestamp};

/// One thing that happened. PHP answers each with the revision it is at.
#[derive(Clone, Serialize)]
#[serde(tag = "type", rename_all = "lowercase")]
pub enum Report {
    /// An unknown machine gave the code of an open line.
    Enrolled {
        /// The line.
        meeting: MeetingId,
        /// The digest of its key.
        key: wire::Digest,
        /// The door it came through.
        door: &'static str,
        /// Who the front door saw.
        caller: String,
        /// The protocol it speaks.
        protocol: u32,
        /// The name its owner gave it.
        name: String,
        /// How many run at once.
        places: u16,
        /// The memory of each place.
        memory_bytes: u64,
        /// The disk for all of them.
        disk_bytes: u64,
    },
    /// A known machine said who it is.
    Connected {
        /// The machine.
        machine: MachineId,
        /// The door it came through.
        door: &'static str,
        /// Who the front door saw.
        caller: String,
        /// What it said.
        hello: Hello,
        /// When it said it, by the clock here, to hold its own clock against.
        heard_at: Timestamp,
    },
    /// An event came in.
    Event {
        /// The machine.
        machine: MachineId,
        /// What it told.
        event: Event,
        /// When it came in, by the clock here.
        heard_at: Timestamp,
    },
    /// A second program with the key of a connected machine was refused.
    Twice {
        /// The machine.
        machine: MachineId,
        /// The door the refused one came through.
        door: &'static str,
        /// Who the front door saw.
        caller: String,
    },
    /// A machine has been without a connection for a minute.
    Gone {
        /// The machine.
        machine: MachineId,
        /// Since when.
        at: Timestamp,
    },
    /// The service is there, though nothing happened.
    Alive,
}

impl Report {
    /// The word PHP knows it by, and the machine it is about: a newer one of both takes the place of an older one.
    pub(crate) fn subject(&self) -> (&'static str, Option<&MachineId>) {
        match self {
            Self::Enrolled { .. } => ("enrolled", None),
            Self::Connected { machine, .. } => ("connected", Some(machine)),
            Self::Event { machine, .. } => ("event", Some(machine)),
            Self::Twice { machine, .. } => ("twice", Some(machine)),
            Self::Gone { machine, .. } => ("gone", Some(machine)),
            Self::Alive => ("alive", None),
        }
    }
}
