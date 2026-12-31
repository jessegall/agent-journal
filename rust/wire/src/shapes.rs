//! The values the requests are made of. Each one can only hold what is valid.

use aws_lc_rs::digest::{SHA256, digest};
use serde::{Deserialize, Serialize};

use crate::Refusal;

/// The letters an id has.
const ID_LETTERS: usize = 26;

/// Whether the text has this length and only small letters and digits from the allowed ones.
fn is_word_of(text: &str, length: usize, last_letter: u8) -> bool {
    text.len() == length && text.bytes().all(|byte| byte.is_ascii_digit() || (b'a'..=last_letter).contains(&byte))
}

macro_rules! text_value {
    ($(#[$meta:meta])* $name:ident, $length:expr, $last:expr) => {
        $(#[$meta])*
        #[derive(Clone, Debug, Deserialize, Eq, PartialEq, Serialize)]
        #[serde(try_from = "String", into = "String")]
        pub struct $name(String);

        impl $name {
            /// The value as it is written.
            pub fn as_str(&self) -> &str {
                &self.0
            }
        }

        impl TryFrom<String> for $name {
            type Error = Refusal;

            fn try_from(text: String) -> Result<Self, Refusal> {
                if is_word_of(&text, $length, $last) { Ok(Self(text)) } else { Err(Refusal::Malformed) }
            }
        }

        impl From<$name> for String {
            fn from(value: $name) -> Self {
                value.0
            }
        }
    };
}

text_value!(
    /// The id the journal gave a machine.
    MachineId, ID_LETTERS, b'z'
);
text_value!(
    /// The number of the line a machine first came with.
    MeetingId, ID_LETTERS, b'z'
);
text_value!(
    /// The user a machine belongs to, whose projects alone it runs.
    OwnerId, ID_LETTERS, b'z'
);
text_value!(
    /// A SHA-256 written as 64 hex letters.
    Digest, 64, b'f'
);

impl Digest {
    /// The digest of the bytes, such as a public key as it stands in the handshake (SPKI).
    pub fn of(bytes: &[u8]) -> Self {
        Self(digest(&SHA256, bytes).as_ref().iter().map(|byte| format!("{byte:02x}")).collect())
    }
}

/// A moment, in seconds since 1970.
pub type Timestamp = u64;

/// The version of the program, such as 1.4.0.
#[derive(Clone, Copy, Debug, Deserialize, Eq, Ord, PartialEq, PartialOrd, Serialize)]
#[serde(try_from = "String", into = "String")]
pub struct Version {
    major: u32,
    minor: u32,
    patch: u32,
}

impl TryFrom<String> for Version {
    type Error = Refusal;

    fn try_from(text: String) -> Result<Self, Refusal> {
        let mut parts = text.split('.').map(part_of);
        let version = Self {
            major: parts.next().ok_or(Refusal::Malformed)??,
            minor: parts.next().ok_or(Refusal::Malformed)??,
            patch: parts.next().ok_or(Refusal::Malformed)??,
        };

        if parts.next().is_some() { Err(Refusal::Malformed) } else { Ok(version) }
    }
}

/// One number of a version: digits without a leading zero.
fn part_of(text: &str) -> Result<u32, Refusal> {
    let is_plain = text.bytes().all(|byte| byte.is_ascii_digit()) && (text == "0" || !text.starts_with('0'));

    if is_plain { text.parse().map_err(|_| Refusal::Malformed) } else { Err(Refusal::Malformed) }
}

impl From<Version> for String {
    fn from(version: Version) -> Self {
        format!("{}.{}.{}", version.major, version.minor, version.patch)
    }
}

/// Whether Docker can be used.
#[derive(Clone, Copy, Debug, Deserialize, Eq, PartialEq, Serialize)]
#[serde(rename_all = "lowercase")]
pub enum Docker {
    /// It answers.
    On,
    /// It is installed and does not answer.
    Off,
    /// It is not installed.
    Missing,
}

/// What the owner allowed at the machine.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub struct Limits {
    /// How many run at once.
    pub places: u16,
    /// The memory of each place.
    pub memory_bytes: u64,
    /// The disk for all of them.
    pub disk_bytes: u64,
}

impl Limits {
    /// Whether each of the three allows something.
    pub fn allows_something(self) -> bool {
        self.places > 0 && self.memory_bytes > 0 && self.disk_bytes > 0
    }
}
