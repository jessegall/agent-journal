//! Verification of the sealed manifest and its program files.

mod manifest;
mod source;
mod trust;

pub use manifest::{MANIFEST, Manifest, PROGRAMS, Program, SEAL};
pub use source::{REPOSITORY, Source};
pub use trust::{Trust, Versions};

/// What says whether a seal belongs to the bytes of a list and comes from where it has to.
pub trait Sealed {
    /// Refused unless the seal holds.
    fn check(&self, bytes: &[u8], bundle: &str) -> Result<(), Refusal>;
}

/// Why a release could not be accepted.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Refusal {
    /// The clock is outside the acceptable range.
    Clock,
    /// The keys could not be authenticated with current TUF metadata.
    Trust,
    /// A signed version is below the version already accepted.
    Rollback,
    /// The attestation could not be verified.
    Seal,
    /// A required certificate claim did not match.
    Source,
    /// The manifest does not describe this release.
    Manifest,
    /// A required program is missing or does not match the manifest.
    Program,
}

impl std::fmt::Display for Refusal {
    fn fmt(&self, formatter: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        write!(formatter, "{self:?}")
    }
}

impl std::error::Error for Refusal {}
