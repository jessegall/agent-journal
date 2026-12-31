//! The lines of `GET /events`, which stays open.

use serde::{Deserialize, Serialize};

use crate::{Docker, Refusal, Timestamp};

/// The most bytes one line may have.
pub const MOST_EVENT_BYTES: usize = 4096;

/// One event, on a line of its own. Before there are runs a machine tells only of its room.
#[derive(Clone, Deserialize, Eq, PartialEq, Serialize)]
#[serde(tag = "type", rename_all = "lowercase", deny_unknown_fields)]
pub enum Event {
    /// What the machine has room for now.
    Room {
        /// The number of the event, which goes on after a restart.
        number: u64,
        /// When it happened.
        at: Timestamp,
        /// How many run at once.
        places: u16,
        /// The memory that is free now, measured; 0 without Docker.
        free_memory_bytes: u64,
        /// The disk that is free now, measured; 0 without Docker.
        free_disk_bytes: u64,
        /// Whether Docker can be used.
        docker: Docker,
    },
}

impl Event {
    /// Reads one line, refused when it is too large or holds what cannot be.
    pub fn read(line: &[u8]) -> Result<Self, Refusal> {
        if line.len() > MOST_EVENT_BYTES {
            return Err(Refusal::TooLarge);
        }

        serde_json::from_slice(line).map_err(|_| Refusal::Malformed)
    }
}
