use std::path::{Path, PathBuf};
use std::time::{SystemTime, UNIX_EPOCH};

use sigstore_tuf::transport::{FetchFuture, Repository};
use sigstore_verify::types::Sha256Hash;
use wire::{Digest, Release};

use super::{Files, Trust, Versions};
use crate::{MANIFEST, Manifest, PROGRAMS, Refusal, SEAL, Source};

const TRIAL_TIME: u64 = 1_798_500_000;
const OLD_ROOT: &[u8] = include_bytes!("../../tests/fixtures/tuf/13.root.json");
const COOP: &str = include_str!("../../tests/fixtures/coop.json");
const WORKFLOW: &str = "https://github.com/trailofbits/coop/.github/workflows/release.yml@refs/tags/v0.10.0";
const REPOSITORY: &str = "1199441815";
const BRANCH: &str = "refs/tags/v0.10.0";

fn trial_files() -> Files {
    Files(Path::new(env!("CARGO_MANIFEST_DIR")).join("tests/fixtures/tuf"))
}

#[tokio::test]
async fn a_public_github_attestation_verifies_after_root_rotation() -> Result<(), Box<dyn std::error::Error>> {
    let trust = Trust::refresh(trial_files(), OLD_ROOT, TRIAL_TIME, Versions::default()).await?;
    assert_eq!(trust.versions().root, 16);
    let digest = Sha256Hash::from_hex("fac703208a931f3b26f23de8f8d2c415d557ec0109e30392ab403fd716793405")?;

    let theirs = Source { repository: REPOSITORY, workflow: WORKFLOW, branch: BRANCH, issuer: Source::OURS.issuer };

    trust.check_from(digest, COOP, &theirs)?;
    assert_eq!(trust.check_from(b"changed", COOP, &theirs), Err(Refusal::Seal));

    for (wrong, refusal) in [
        (Source { repository: Source::OURS.repository, ..theirs }, Refusal::Source),
        (Source { branch: Source::OURS.branch, ..theirs }, Refusal::Source),
        (Source { workflow: Source::OURS.workflow, ..theirs }, Refusal::Seal),
        (Source { issuer: "https://accounts.google.com", ..theirs }, Refusal::Seal),
        (Source::OURS, Refusal::Seal),
    ] {
        assert_eq!(trust.check_from(digest, COOP, &wrong), Err(refusal), "{wrong:?}");
    }

    Ok(())
}

#[tokio::test]
async fn expired_metadata_and_lower_versions_are_refused() {
    let floor = Versions { root: 17, ..Versions::default() };
    let refresh = Trust::refresh(trial_files(), OLD_ROOT, TRIAL_TIME, floor).await;
    assert!(matches!(refresh, Err(Refusal::Rollback)));

    let late = TRIAL_TIME + 30 * 24 * 60 * 60;
    let refresh = Trust::refresh(trial_files(), OLD_ROOT, late, Versions::default()).await;
    assert!(matches!(refresh, Err(Refusal::Trust)));
}

struct ChangedFiles {
    missing: Option<&'static str>,
    changed_target: bool,
}

impl Repository for ChangedFiles {
    fn fetch_metadata<'a>(&'a self, name: &'a str, limit: u64) -> FetchFuture<'a> {
        Box::pin(async move {
            if self.missing == Some(name) {
                return Ok(None);
            }

            trial_files().fetch_metadata(name, limit).await
        })
    }

    fn fetch_target<'a>(&'a self, name: &'a str, limit: u64) -> FetchFuture<'a> {
        Box::pin(async move {
            let mut answer = trial_files().fetch_target(name, limit).await?;
            if self.changed_target
                && let Some(byte) = answer.as_mut().and_then(|bytes| bytes.first_mut())
            {
                *byte ^= 1;
            }

            Ok(answer)
        })
    }
}

#[tokio::test]
async fn a_missing_root_or_corrupted_target_refuses_the_chain() {
    for repository in [
        ChangedFiles { missing: Some("15.root.json"), changed_target: false },
        ChangedFiles { missing: None, changed_target: true },
    ] {
        let result = Trust::refresh(repository, OLD_ROOT, TRIAL_TIME, Versions::default()).await;
        assert!(matches!(result, Err(Refusal::Trust)));
    }
}

#[tokio::test]
async fn our_published_release_verifies_from_the_older_root() -> Result<(), Box<dyn std::error::Error>> {
    let Some(folder) = std::env::var_os("JOURNAL_MACHINE_RELEASE").map(PathBuf::from) else { return Ok(()) };
    let now = SystemTime::now().duration_since(UNIX_EPOCH)?.as_secs();
    let trust = Trust::refresh(Files(folder.join("tuf")), OLD_ROOT, now, Versions::default()).await?;
    let manifest = std::fs::read(folder.join(MANIFEST))?;
    let bundle = std::fs::read_to_string(folder.join(SEAL))?;
    let digest = Digest::of(&manifest);
    let release = Release::built()?;
    let manifest = Manifest::open(&trust, &manifest, &bundle, release.version, &digest)?;

    for (system, file) in PROGRAMS {
        let bytes = std::fs::read(folder.join(file))?;
        manifest.file(system).check(&bytes)?;
    }

    Ok(())
}
