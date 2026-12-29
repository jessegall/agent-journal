//! What the owner allows, which only the owner changes, at the machine.

use serde::{Deserialize, Serialize};
use wire::Limits;

/// The bytes of a megabyte, a gigabyte and a terabyte, as memory is counted.
const UNITS: [(&str, u64); 3] = [("MB", 1 << 20), ("GB", 1 << 30), ("TB", 1 << 40)];

/// What the owner allowed. No request changes it.
#[derive(Clone, Copy, Debug, Deserialize, Eq, PartialEq, Serialize)]
#[serde(deny_unknown_fields)]
pub struct Allowed {
    /// How many run at once.
    pub places: u16,
    /// The memory of each place.
    pub memory_bytes: u64,
    /// The disk for all of them.
    pub disk_bytes: u64,
}

impl Default for Allowed {
    /// What is proposed at the first meeting.
    fn default() -> Self {
        Self { places: 3, memory_bytes: 4 << 30, disk_bytes: 20 << 30 }
    }
}

impl Allowed {
    /// The file it is kept in.
    pub const FILE: &'static str = "allowed.json";

    /// The same as the journal is told of it.
    pub fn limits(self) -> Limits {
        Limits { places: self.places, memory_bytes: self.memory_bytes, disk_bytes: self.disk_bytes }
    }

    /// Whether each of the three allows something, and the memory of all places can be counted.
    pub fn is_possible(self) -> bool {
        self.limits().allows_something() && self.memory_bytes.checked_mul(u64::from(self.places)).is_some()
    }

    /// The memory of all places together.
    pub fn all_memory_bytes(self) -> u64 {
        self.memory_bytes.saturating_mul(u64::from(self.places))
    }
}

/// The bytes of an amount such as `4 GB` or `512 MB`; a number alone counts as gigabytes. None when it says nothing.
pub fn amount_of(text: &str) -> Option<u64> {
    let text = text.trim().to_ascii_uppercase();
    let (digits, unit) = UNITS
        .iter()
        .find_map(|(word, unit)| text.strip_suffix(word).map(|digits| (digits, *unit)))
        .unwrap_or((text.as_str(), 1 << 30));
    let number: u64 = digits.trim().parse().ok()?;

    number.checked_mul(unit).filter(|bytes| *bytes > 0)
}

/// An amount as it is shown, in the largest unit that leaves no rest.
pub(crate) fn shown_amount(bytes: u64) -> String {
    let (word, unit) = UNITS.iter().rev().find(|(_, unit)| bytes.is_multiple_of(*unit)).unwrap_or(&("MB", 1 << 20));

    format!("{} {word}", bytes / unit)
}
