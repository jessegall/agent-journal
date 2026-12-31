//! What a machine says of itself at `GET /hello`.

use std::num::NonZeroU64;

use serde::{Deserialize, Deserializer, Serialize, Serializer};

use crate::{Docker, MeetingId, Refusal, Timestamp, Version};

/// The most bytes the answer may have.
pub const MOST_HELLO_BYTES: usize = 4096;

/// The most characters the reason of a refused update has.
const MOST_REASON_CHARACTERS: usize = 200;

/// The system a program was built for.
#[derive(Clone, Copy, Debug, Deserialize, Eq, PartialEq, Serialize)]
#[serde(rename_all = "kebab-case")]
pub enum System {
    /// A Mac with an ARM processor.
    MacArm,
    /// A Mac with an Intel processor.
    MacIntel,
    /// Linux on ARM.
    LinuxArm,
    /// Linux on Intel.
    LinuxIntel,
}

/// The answer to `GET /hello`. Every field is there; `""` and `0` stand for none.
#[derive(Clone, Deserialize, Eq, PartialEq, Serialize)]
#[serde(deny_unknown_fields)]
pub struct Hello {
    /// The protocol the program speaks.
    pub protocol: u32,
    /// The version of the program.
    pub version: Version,
    /// Since when it runs.
    pub running_since: Timestamp,
    /// What it was built for.
    pub system: System,
    /// Whether Docker can be used.
    pub docker: Docker,
    /// The time of the machine.
    pub clock: Timestamp,
    /// The highest order number it saw.
    pub highest_order: u64,
    /// The meeting its yes names; none while it has no yes.
    #[serde(serialize_with = "write_meeting", deserialize_with = "read_meeting")]
    pub meeting: Option<MeetingId>,
    /// How many run at once.
    pub places: u16,
    /// The memory of each place.
    pub memory_bytes: u64,
    /// The disk for all of them.
    pub disk_bytes: u64,
    /// Why the last update was refused; none when it was not.
    #[serde(serialize_with = "write_reason", deserialize_with = "read_reason")]
    pub update_refused: Option<String>,
    /// The number of the first connection, which only a second one names.
    #[serde(serialize_with = "write_number", deserialize_with = "read_number")]
    pub first: Option<NonZeroU64>,
    /// Whether somebody works at the machine; only from protocol 2 on.
    #[serde(default, skip_serializing_if = "Option::is_none")]
    pub attended: Option<bool>,
    /// Whether tests nobody named it for may come; only from protocol 2 on.
    #[serde(default, skip_serializing_if = "Option::is_none")]
    pub by_itself: Option<bool>,
}

impl Hello {
    /// Reads the answer, refused when it is too large or holds what cannot be.
    pub fn read(bytes: &[u8]) -> Result<Self, Refusal> {
        if bytes.len() > MOST_HELLO_BYTES {
            return Err(Refusal::TooLarge);
        }

        serde_json::from_slice(bytes).map_err(|_| Refusal::Malformed)
    }
}

fn write_meeting<S: Serializer>(meeting: &Option<MeetingId>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.serialize_str(meeting.as_ref().map_or("", MeetingId::as_str))
}

fn read_meeting<'de, D: Deserializer<'de>>(deserializer: D) -> Result<Option<MeetingId>, D::Error> {
    let text = String::deserialize(deserializer)?;

    if text.is_empty() { Ok(None) } else { MeetingId::try_from(text).map(Some).map_err(serde::de::Error::custom) }
}

fn write_reason<S: Serializer>(reason: &Option<String>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.serialize_str(reason.as_deref().unwrap_or_default())
}

fn read_reason<'de, D: Deserializer<'de>>(deserializer: D) -> Result<Option<String>, D::Error> {
    let text = String::deserialize(deserializer)?;

    if text.chars().count() > MOST_REASON_CHARACTERS {
        return Err(serde::de::Error::custom(Refusal::TooLarge));
    }

    Ok(Some(text).filter(|reason| !reason.is_empty()))
}

fn write_number<S: Serializer>(number: &Option<NonZeroU64>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.serialize_u64(number.map_or(0, NonZeroU64::get))
}

fn read_number<'de, D: Deserializer<'de>>(deserializer: D) -> Result<Option<NonZeroU64>, D::Error> {
    u64::deserialize(deserializer).map(NonZeroU64::new)
}
