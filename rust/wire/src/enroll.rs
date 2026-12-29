//! What an unknown machine answers to `GET /enroll`, the one thing asked of it before the yes.

use serde::{Deserialize, Serialize};

use crate::{Limits, Refusal};

/// The most bytes the answer may have.
pub const MOST_ENROLL_BYTES: usize = 4096;

/// The most letters the code of a line has.
const MOST_CODE_LETTERS: usize = 64;

/// The most characters the name of a machine has.
const MOST_NAME_CHARACTERS: usize = 60;

/// The code of the line, the name of the machine and what its owner allows.
#[derive(Clone, Deserialize, Eq, PartialEq, Serialize)]
#[serde(deny_unknown_fields)]
pub struct Enroll {
    /// The protocol the program speaks.
    pub protocol: u32,
    /// The code at the end of the line.
    pub code: String,
    /// The name its owner gave the machine.
    pub name: String,
    /// How many run at once.
    pub places: u16,
    /// The memory of each place.
    pub memory_bytes: u64,
    /// The disk for all of them.
    pub disk_bytes: u64,
}

impl Enroll {
    /// Reads the answer, refused when it is too large or holds what cannot be.
    pub fn read(bytes: &[u8]) -> Result<Self, Refusal> {
        if bytes.len() > MOST_ENROLL_BYTES {
            return Err(Refusal::TooLarge);
        }

        let enroll: Self = serde_json::from_slice(bytes).map_err(|_| Refusal::Malformed)?;

        if enroll.has_code() && enroll.has_name() && enroll.limits().allows_something() {
            Ok(enroll)
        } else {
            Err(Refusal::Malformed)
        }
    }

    /// What the owner allows.
    pub fn limits(&self) -> Limits {
        Limits { places: self.places, memory_bytes: self.memory_bytes, disk_bytes: self.disk_bytes }
    }

    fn has_code(&self) -> bool {
        !self.code.is_empty()
            && self.code.len() <= MOST_CODE_LETTERS
            && self.code.bytes().all(|byte| byte.is_ascii_alphanumeric() || byte == b'-')
    }

    fn has_name(&self) -> bool {
        !self.name.is_empty()
            && self.name.chars().count() <= MOST_NAME_CHARACTERS
            && !self.name.chars().any(char::is_control)
    }
}
