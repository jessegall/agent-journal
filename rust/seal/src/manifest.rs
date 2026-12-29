//! The manifest lists the only four binaries a machine release may contain.

use serde::Deserialize;
use wire::{Digest, Release, System, Version};

use crate::{Refusal, Sealed};

/// The attested release manifest.
pub const MANIFEST: &str = "manifest.json";
/// The GitHub attestation bundle.
pub const SEAL: &str = "seal.json";
/// The files in a complete machine release, by system.
pub const PROGRAMS: [(System, &str); 4] = [
    (System::MacArm, "journal-machine-mac-arm"),
    (System::MacIntel, "journal-machine-mac-intel"),
    (System::LinuxArm, "journal-machine-linux-arm"),
    (System::LinuxIntel, "journal-machine-linux-intel"),
];

/// The expected length and digest of a single binary.
#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Program {
    length: u64,
    digest: Digest,
}

impl Program {
    /// The largest binary accepted in a machine release.
    pub const MAX_BYTES: usize = 64 * 1024 * 1024;

    /// Checks the binary for the selected system against the signed length and digest.
    pub fn check(&self, bytes: &[u8]) -> Result<(), Refusal> {
        if self.length != bytes.len() as u64 || self.digest != Digest::of(bytes) {
            return Err(Refusal::Program);
        }

        Ok(())
    }
}

#[derive(Deserialize)]
#[serde(rename_all = "kebab-case", deny_unknown_fields)]
struct Files {
    mac_arm: Program,
    mac_intel: Program,
    linux_arm: Program,
    linux_intel: Program,
}

/// The contents of a verified machine release manifest.
#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Manifest {
    product: String,
    version: Version,
    protocol: u32,
    lowest: Version,
    files: Files,
}

impl Manifest {
    /// The largest manifest or attestation bundle accepted.
    pub const MAX_BYTES: usize = 256 * 1024;

    /// Authenticates and reads a manifest for the exact release and digest chosen by the journal.
    pub fn open(
        seal: &impl Sealed,
        bytes: &[u8],
        bundle: &str,
        version: Version,
        digest: &Digest,
    ) -> Result<Self, Refusal> {
        if bytes.len() > Self::MAX_BYTES || bundle.len() > Self::MAX_BYTES || &Digest::of(bytes) != digest {
            return Err(Refusal::Manifest);
        }

        seal.check(bytes, bundle)?;

        let manifest: Self = serde_json::from_slice(bytes).map_err(|_| Refusal::Manifest)?;

        if manifest.product != "journal-machine"
            || manifest.version != version
            || manifest.protocol == 0
            || manifest.lowest > version
        {
            return Err(Refusal::Manifest);
        }

        for (system, _) in PROGRAMS {
            let length = manifest.file(system).length;
            if length == 0 || length > Program::MAX_BYTES as u64 {
                return Err(Refusal::Manifest);
            }
        }

        Ok(manifest)
    }

    /// The release numbers signed by GitHub.
    pub fn release(&self) -> Release {
        Release { version: self.version, protocol: self.protocol, lowest: self.lowest }
    }

    /// The expected contents of the program for this system.
    pub fn file(&self, system: System) -> &Program {
        match system {
            System::MacArm => &self.files.mac_arm,
            System::MacIntel => &self.files.mac_intel,
            System::LinuxArm => &self.files.linux_arm,
            System::LinuxIntel => &self.files.linux_intel,
        }
    }
}
