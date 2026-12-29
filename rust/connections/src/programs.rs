//! Stages an attempt privately and publishes a verified release by directory rename.

use std::io::ErrorKind;
use std::path::{Path, PathBuf};

use seal::{MANIFEST, Manifest, PROGRAMS, Program, Refusal, SEAL, Trust, Versions};
use serde::Deserialize;
use tokio::fs;
use tokio::io::{AsyncReadExt, AsyncWriteExt};
use wire::{Digest, Release, Version};

#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
pub(crate) struct Check {
    pub(crate) digest: Digest,
}

pub(crate) struct Attempt {
    root: PathBuf,
    stage: PathBuf,
    destination: PathBuf,
    release: Release,
}

impl Attempt {
    pub(crate) fn new(root: &Path, version: &str, transfer: &str) -> Option<Self> {
        let version = Version::try_from(version.to_owned()).ok()?;
        let transfer = Digest::try_from(transfer.to_owned()).ok()?;
        let release = Release::built().ok()?;
        if version != release.version {
            return None;
        }

        let number = String::from(version);
        let stage = root.join(format!(".{number}-{}", transfer.as_str()));
        Some(Self { root: root.to_owned(), stage, destination: root.join(number), release })
    }

    pub(crate) async fn put(&self, name: &str, bytes: &[u8]) -> std::io::Result<()> {
        let path = self.stage.join(name);
        let parent = path.parent().ok_or(ErrorKind::InvalidInput)?;
        fs::create_dir_all(parent).await?;
        let mut file = fs::OpenOptions::new().create_new(true).write(true).open(path).await?;
        file.write_all(bytes).await
    }

    pub(crate) async fn discard(&self) {
        fs::remove_dir_all(&self.stage).await.ok();
    }

    pub(crate) async fn finish(&self, digest: &Digest) -> Result<(), Refusal> {
        let result = self.keep(digest).await;
        self.discard().await;
        result
    }

    async fn keep(&self, digest: &Digest) -> Result<(), Refusal> {
        let trust = Trust::read(&self.stage.join("tuf"), crate::now(), Versions::default()).await?;
        let body = read(&self.stage.join(MANIFEST), Manifest::MAX_BYTES).await?;
        let bundle = read(&self.stage.join(SEAL), Manifest::MAX_BYTES).await?;
        let bundle = std::str::from_utf8(&bundle).map_err(|_| Refusal::Seal)?;
        let manifest = Manifest::open(&trust, &body, bundle, self.release.version, digest)?;
        let release = manifest.release();
        if release.protocol != self.release.protocol || release.lowest != self.release.lowest {
            return Err(Refusal::Manifest);
        }

        for (system, file) in PROGRAMS {
            let bytes = read(&self.stage.join(file), Program::MAX_BYTES).await?;
            manifest.file(system).check(&bytes)?;
        }

        if fs::rename(&self.stage, &self.destination).await.is_err() {
            self.check_kept(digest, &manifest).await?;
        }

        self.prune().await;
        Ok(())
    }

    async fn check_kept(&self, digest: &Digest, manifest: &Manifest) -> Result<(), Refusal> {
        let kept = read(&self.destination.join(MANIFEST), Manifest::MAX_BYTES).await?;
        if &Digest::of(&kept) != digest {
            return Err(Refusal::Manifest);
        }
        for (system, file) in PROGRAMS {
            let bytes = read(&self.destination.join(file), Program::MAX_BYTES).await?;
            manifest.file(system).check(&bytes)?;
        }

        Ok(())
    }

    async fn prune(&self) {
        let Ok(mut entries) = fs::read_dir(&self.root).await else { return };
        let mut versions = Vec::new();
        while let Ok(Some(entry)) = entries.next_entry().await {
            let Ok(name) = entry.file_name().into_string() else { continue };
            if let Ok(version) = Version::try_from(name) {
                versions.push((version, entry.path()));
            }
        }

        versions.sort_unstable_by_key(|(version, _)| std::cmp::Reverse(*version));
        for (_, folder) in versions.into_iter().skip(2) {
            fs::remove_dir_all(folder).await.ok();
        }
    }
}

pub(crate) fn upload(name: &str) -> Option<(String, usize)> {
    if matches!(name, MANIFEST | SEAL) {
        return Some((name.to_owned(), Manifest::MAX_BYTES));
    }
    if PROGRAMS.iter().any(|(_, file)| *file == name) {
        return Some((name.to_owned(), Program::MAX_BYTES));
    }

    let name = name.strip_prefix("tuf-")?;
    let limit = 5_000_000;
    if name == "timestamp.json" || is_versioned_metadata(name) {
        return Some((format!("tuf/{name}"), limit));
    }
    let hash = name.strip_suffix(".trusted_root.json")?;
    Digest::try_from(hash.to_owned()).ok()?;

    Some((format!("tuf/targets/{name}"), limit))
}

fn is_versioned_metadata(name: &str) -> bool {
    let Some((number, role)) = name.split_once('.') else { return false };
    number.parse::<u64>().is_ok_and(|version| version.to_string() == number)
        && matches!(role, "root.json" | "snapshot.json" | "targets.json")
}

async fn read(path: &Path, limit: usize) -> Result<Vec<u8>, Refusal> {
    let file = fs::File::open(path).await.map_err(|_| Refusal::Program)?;
    let mut bytes = Vec::new();
    file.take(limit as u64 + 1).read_to_end(&mut bytes).await.map_err(|_| Refusal::Program)?;
    if bytes.len() > limit {
        return Err(Refusal::Program);
    }

    Ok(bytes)
}
