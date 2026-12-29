//! Which program this is.

use serde::Deserialize;

use crate::{Refusal, Version};

/// The version and protocol numbers, from the one file that says them, which PHP reads too.
#[derive(Clone, Copy, Debug, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Release {
    /// The version of this program.
    pub version: Version,
    /// Goes up only when one side could no longer read the other.
    pub protocol: u32,
    /// The lowest version still allowed.
    pub lowest: Version,
}

impl Release {
    /// What was built into this program.
    pub fn built() -> Result<Self, Refusal> {
        serde_json::from_str(include_str!("../../../resources/machines/program.json")).map_err(|_| Refusal::Malformed)
    }
}
