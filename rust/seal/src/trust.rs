//! Offline Sigstore verification against a fresh chain from the built-in TUF root.

use std::fs::File;
use std::io::{ErrorKind, Read};
use std::path::{Component, Path, PathBuf};
use std::time::{Duration, UNIX_EPOCH};

use serde::{Deserialize, Serialize};
use sigstore_tuf::client::Updater;
use sigstore_tuf::error::Error;
use sigstore_tuf::transport::{FetchFuture, Repository};
use sigstore_verify::trust_root::TrustedRoot;
use sigstore_verify::types::{Artifact, Bundle};
use sigstore_verify::{VerificationPolicy, Verifier};
use wire::Timestamp;

use crate::{Refusal, Sealed, Source};

const ROOT: &[u8] = include_bytes!("../../../resources/machines/sigstore-root.json");
const TARGET: &str = "trusted_root.json";

/// The lowest acceptable version of each role, across verification runs.
#[derive(Clone, Copy, Debug, Default, Deserialize, Eq, PartialEq, Serialize)]
#[serde(deny_unknown_fields)]
pub struct Versions {
    root: u64,
    timestamp: u64,
    snapshot: u64,
    targets: u64,
}

impl Versions {
    /// The version of the newest root.
    pub fn root(self) -> u64 {
        self.root
    }

    fn accepts(self, next: Self) -> bool {
        next.root >= self.root
            && next.timestamp >= self.timestamp
            && next.snapshot >= self.snapshot
            && next.targets >= self.targets
    }
}

/// The Sigstore keys authenticated by the pinned TUF root.
pub struct Trust {
    root: TrustedRoot,
    versions: Versions,
}

impl Trust {
    /// Refreshes the chain and authenticates the top-level Sigstore target using the caller's clock and version floor.
    pub async fn read(folder: &Path, now: Timestamp, floor: Versions) -> Result<Self, Refusal> {
        Self::read_from(folder, ROOT, now, floor).await
    }

    /// The same as [`Trust::read`], with the chain starting at this root, such as that of an older program.
    pub async fn read_from(folder: &Path, pinned: &[u8], now: Timestamp, floor: Versions) -> Result<Self, Refusal> {
        Self::refresh(Files(folder.to_owned()), pinned, now, floor).await
    }

    async fn refresh(
        repository: impl Repository + 'static,
        pinned: &[u8],
        now: Timestamp,
        floor: Versions,
    ) -> Result<Self, Refusal> {
        let now = UNIX_EPOCH.checked_add(Duration::from_secs(now)).ok_or(Refusal::Clock)?;
        let now = now.try_into().map_err(|_| Refusal::Clock)?;
        let mut updater = Updater::new(repository, pinned).map_err(|_| Refusal::Trust)?;
        updater.refresh(now).await.map_err(|_| Refusal::Trust)?;

        let trusted = updater.trusted();
        let top = trusted.targets_role("targets").ok_or(Refusal::Trust)?;
        let versions = Versions {
            root: trusted.root().version,
            timestamp: trusted.timestamp().ok_or(Refusal::Trust)?.version,
            snapshot: trusted.snapshot().ok_or(Refusal::Trust)?.version,
            targets: top.version,
        };
        if !floor.accepts(versions) {
            return Err(Refusal::Rollback);
        }
        let target = top.target(TARGET).ok_or(Refusal::Trust)?;
        let bytes = updater.download_target(target, TARGET).await.map_err(|_| Refusal::Trust)?;
        let json = std::str::from_utf8(&bytes).map_err(|_| Refusal::Trust)?;
        let root = TrustedRoot::from_json(json).map_err(|_| Refusal::Trust)?;

        Ok(Self { root, versions })
    }

    /// The versions of the verified metadata, for the next update's floor.
    pub fn versions(&self) -> Versions {
        self.versions
    }

    /// Whether the seal belongs to these bytes, or to the digest of them, and comes from this source, was started by a
    /// push and was built on a computer of GitHub.
    pub fn check_from<'a>(
        &self,
        artifact: impl Into<Artifact<'a>>,
        bundle: &str,
        source: &Source<'_>,
    ) -> Result<(), Refusal> {
        let bundle = Bundle::from_json(bundle).map_err(|_| Refusal::Seal)?;
        let policy = VerificationPolicy::new(source.workflow, source.issuer);
        let verifier = Verifier::new(&self.root).map_err(|_| Refusal::Trust)?;
        let verified = verifier.verify(artifact, &bundle, &policy).map_err(|_| Refusal::Seal)?;
        let claims = &verified.certificate().ok_or(Refusal::Source)?.ci_claims;

        if claims.source_repository_identifier.as_deref() != Some(source.repository)
            || claims.source_repository_ref.as_deref() != Some(source.branch)
            || claims.build_trigger.as_deref() != Some("push")
            || claims.runner_environment.as_deref() != Some("github-hosted")
        {
            return Err(Refusal::Source);
        }

        Ok(())
    }
}

impl Sealed for Trust {
    fn check(&self, bytes: &[u8], bundle: &str) -> Result<(), Refusal> {
        self.check_from(bytes, bundle, &Source::OURS)
    }
}

#[cfg(test)]
#[path = "trust/tests.rs"]
mod tests;

/// A bounded local copy of the metadata and target bytes provided by the journal.
struct Files(PathBuf);

impl Files {
    fn read(path: &Path, limit: u64) -> Result<Option<Vec<u8>>, Error> {
        let file = match File::open(path) {
            Ok(file) => file,
            Err(error) if error.kind() == ErrorKind::NotFound => return Ok(None),
            Err(error) => return Err(Error::io("Could not open trust metadata", error)),
        };
        let mut bytes = Vec::new();
        file.take(limit.saturating_add(1))
            .read_to_end(&mut bytes)
            .map_err(|error| Error::io("Could not read trust metadata", error))?;

        if bytes.len() as u64 > limit {
            return Err(Error::transport("Trust metadata exceeds its size limit"));
        }

        Ok(Some(bytes))
    }
}

impl Repository for Files {
    fn fetch_metadata<'a>(&'a self, name: &'a str, limit: u64) -> FetchFuture<'a> {
        Box::pin(async move {
            if name.is_empty()
                || !name.bytes().all(|byte| byte.is_ascii_alphanumeric() || byte == b'.')
                || !matches!(Path::new(name).components().next(), Some(Component::Normal(_)))
            {
                return Err(Error::transport("Invalid trust metadata name"));
            }

            Self::read(&self.0.join(name), limit)
        })
    }

    fn fetch_target<'a>(&'a self, name: &'a str, limit: u64) -> FetchFuture<'a> {
        Box::pin(async move {
            if name.is_empty()
                || !name.bytes().all(|byte| byte.is_ascii_alphanumeric() || byte == b'_' || byte == b'.')
                || !matches!(Path::new(name).components().next(), Some(Component::Normal(_)))
            {
                return Err(Error::transport("Invalid trust target name"));
            }

            Self::read(&self.0.join("targets").join(name), limit)
        })
    }
}
