//! A newer program: what the journal offers is checked, staged and started, and the one before comes back only when
//! the new one does not start.

use std::fs::{self, DirBuilder, OpenOptions};
use std::future::Future;
use std::io::{self, Write as _};
use std::os::unix::fs::{DirBuilderExt as _, OpenOptionsExt as _};
use std::path::{Path, PathBuf};
use std::process::Stdio;
use std::time::Duration;

use seal::{MANIFEST, Manifest, PROGRAMS, SEAL, Sealed, Trust, Versions};
use serde::{Deserialize, Serialize};
use wire::{Digest, ProgramChoice, System, Timestamp, Version};

use crate::Folder;

/// The folder of the programs, inside that of the program.
const PROGRAMS_FOLDER: &str = "program";

/// Where an offer is written before it is checked.
const STAGE: &str = ".stage";

/// The name of the program in its folder.
pub const PROGRAM_FILE: &str = "journal-machine";

/// How long `check` of a new program may take.
const CHECK_PATIENCE: Duration = Duration::from_secs(10);

/// Why a newer program was not taken. The one that runs stays and goes on.
#[derive(Clone, Copy, Debug, Deserialize, Eq, PartialEq, Serialize)]
pub enum Refused {
    /// It is not signed by the journal, or for another machine or meeting.
    NotSigned,
    /// The clock of the machine cannot be right.
    Clock,
    /// The version is not above the one that runs or ran.
    NotNewer,
    /// The version is below the lowest still allowed.
    BelowLowest,
    /// The keys of the seal do not hold or have expired.
    Keys,
    /// The keys of the seal are older than those seen before.
    OldKeys,
    /// A root of the keys between the old and the new one is not there.
    MissingRoot,
    /// The seal does not hold for the list.
    Seal,
    /// The seal was made somewhere else.
    Source,
    /// The list is not the one the journal named, or does not describe this release.
    List,
    /// The program is built for another system.
    OtherSystem,
    /// The program differs from what the list says.
    Changed,
    /// The new program does not start.
    NoStart,
    /// It could not be written down.
    Disk,
}

impl Refused {
    /// The key of the text that says why.
    pub fn text(self) -> &'static str {
        match self {
            Self::NotSigned => "refused_not_signed",
            Self::Clock => "refused_clock",
            Self::NotNewer => "refused_not_newer",
            Self::BelowLowest => "refused_below_lowest",
            Self::Keys => "refused_keys",
            Self::OldKeys => "refused_old_keys",
            Self::MissingRoot => "refused_missing_root",
            Self::Seal => "refused_seal",
            Self::Source => "refused_source",
            Self::List => "refused_list",
            Self::OtherSystem => "refused_system",
            Self::Changed => "refused_changed",
            Self::NoStart => "refused_no_start",
            Self::Disk => "refused_disk",
        }
    }
}

impl From<seal::Refusal> for Refused {
    fn from(refusal: seal::Refusal) -> Self {
        match refusal {
            seal::Refusal::Clock => Self::Clock,
            seal::Refusal::Trust => Self::Keys,
            seal::Refusal::Rollback => Self::OldKeys,
            seal::Refusal::Seal => Self::Seal,
            seal::Refusal::Source => Self::Source,
            seal::Refusal::Manifest => Self::List,
            seal::Refusal::Program => Self::Changed,
        }
    }
}

/// Reads the keys a seal is checked with.
pub trait Seals {
    /// What checks a seal once the keys held.
    type Seal: Sealed;

    /// The check over the keys in this folder, and their versions, which are never below the floor.
    fn read(
        &self,
        folder: &Path,
        now: Timestamp,
        floor: Versions,
    ) -> impl Future<Output = Result<(Self::Seal, Versions), seal::Refusal>>;
}

/// The keys of Sigstore as the program brings them, and the source built into it.
#[derive(Clone, Copy, Debug, Default)]
pub struct Sigstore;

impl Seals for Sigstore {
    type Seal = Trust;

    async fn read(&self, folder: &Path, now: Timestamp, floor: Versions) -> Result<(Trust, Versions), seal::Refusal> {
        let trust = Trust::read(folder, now, floor).await?;
        let versions = trust.versions();

        Ok((trust, versions))
    }
}

/// An offer whose signature, machine, meeting, clock and version held.
pub struct Offer {
    /// What the journal signed.
    pub choice: ProgramChoice,
    /// The files that came with it.
    pub carried: Vec<u8>,
}

/// A newer program that is written down, checked and ready to run.
#[derive(Clone, Debug)]
pub struct Prepared {
    /// Its version.
    pub version: Version,
    /// Where it lies.
    pub path: PathBuf,
    /// The lowest version its list still allows.
    pub lowest: Version,
    /// The versions of the keys its seal was checked with.
    pub keys: Versions,
    /// When the journal signed the offer.
    pub signed_at: Timestamp,
}

/// What a machine checks an offer with beside the offer itself.
#[derive(Clone, Copy, Debug)]
pub struct Against {
    /// The system of the machine.
    pub system: System,
    /// The time now.
    pub now: Timestamp,
    /// The versions of the keys that were seen.
    pub keys: Versions,
}

/// Checks the files of the offer as they lie on the disk, and keeps the program when all hold.
pub async fn prepare(
    seals: &impl Seals,
    folder: &Folder,
    offer: &Offer,
    against: Against,
) -> Result<Prepared, Refused> {
    let programs = folder.file(PROGRAMS_FOLDER);
    let stage = programs.join(STAGE);
    let kept = prepare_in(seals, &programs, &stage, offer, against).await;

    fs::remove_dir_all(&stage).ok();

    kept
}

async fn prepare_in(
    seals: &impl Seals,
    programs: &Path,
    stage: &Path,
    offer: &Offer,
    against: Against,
) -> Result<Prepared, Refused> {
    let highest_root = write_stage(stage, &offer.carried, against.system)?;
    let manifest = read_bounded(&stage.join(MANIFEST), Manifest::MAX_BYTES)?;
    let bundle = read_bounded(&stage.join(SEAL), Manifest::MAX_BYTES)?;
    let bundle = String::from_utf8(bundle).map_err(|_| Refused::Seal)?;
    let (seal, keys) = seals.read(&stage.join("tuf"), against.now, against.keys).await?;

    // The chain stops at the first root that is not there.
    if keys.root() < highest_root {
        return Err(Refused::MissingRoot);
    }

    let choice = &offer.choice;
    let manifest = Manifest::open(&seal, &manifest, &bundle, choice.version, &choice.list)?;
    let program = read_bounded(&stage.join(PROGRAM_FILE), seal::Program::MAX_BYTES)?;

    if manifest.file(against.system).check(&program).is_err() {
        let is_of_another = PROGRAMS.iter().any(|(system, _)| manifest.file(*system).check(&program).is_ok());

        return Err(if is_of_another { Refused::OtherSystem } else { Refused::Changed });
    }

    let folder = programs.join(String::from(choice.version));

    fs::remove_dir_all(&folder).ok();
    fs::rename(stage, &folder).map_err(|_| Refused::Disk)?;

    let path = folder.join(PROGRAM_FILE);

    if !starts(&path, choice.version).await {
        fs::remove_dir_all(&folder).ok();

        return Err(Refused::NoStart);
    }

    Ok(Prepared { version: choice.version, path, lowest: manifest.release().lowest, keys, signed_at: choice.signed_at })
}

/// Writes what was carried, and gives the number of the newest root among it; 0 without one.
fn write_stage(stage: &Path, carried: &[u8], system: System) -> Result<u64, Refused> {
    let files = wire::read_files(carried).map_err(|_| Refused::List)?;
    let name_of = |system| PROGRAMS.iter().find(|(candidate, _)| *candidate == system).map(|(_, name)| *name);
    let own = name_of(system).ok_or(Refused::OtherSystem)?;

    if !files.contains_key(SEAL) {
        return Err(Refused::Seal);
    }

    if !files.contains_key(own) {
        let has_another = PROGRAMS.iter().any(|(_, name)| files.contains_key(name));

        return Err(if has_another { Refused::OtherSystem } else { Refused::Changed });
    }

    fs::remove_dir_all(stage).ok();
    DirBuilder::new().recursive(true).mode(0o700).create(stage.join("tuf/targets")).map_err(|_| Refused::Disk)?;

    let mut highest_root = 0;

    for (name, bytes) in files {
        let (path, mode) = if name == MANIFEST || name == SEAL {
            (stage.join(name), 0o600)
        } else if name == own {
            (stage.join(PROGRAM_FILE), 0o700)
        } else if let Some(metadata) = name.strip_prefix("tuf-") {
            highest_root = highest_root.max(root_number(metadata));

            let folder = if metadata.ends_with(".trusted_root.json") { "tuf/targets" } else { "tuf" };

            (stage.join(folder).join(metadata), 0o600)
        } else {
            return Err(Refused::List);
        };

        write_new(&path, bytes, mode).map_err(|_| Refused::Disk)?;
    }

    Ok(highest_root)
}

/// The number of a root file, such as 16 of `16.root.json`; 0 for any other.
fn root_number(name: &str) -> u64 {
    name.strip_suffix(".root.json").and_then(|number| number.parse().ok()).unwrap_or(0)
}

fn write_new(path: &Path, bytes: &[u8], mode: u32) -> io::Result<()> {
    let mut file = OpenOptions::new().write(true).create_new(true).mode(mode).open(path)?;

    file.write_all(bytes)?;
    file.sync_all()
}

fn read_bounded(path: &Path, limit: usize) -> Result<Vec<u8>, Refused> {
    let found = fs::metadata(path).map_err(|_| Refused::List)?;

    if found.len() > limit as u64 {
        return Err(Refused::List);
    }

    fs::read(path).map_err(|_| Refused::Disk)
}

/// Whether `check` of the program works and names this version.
async fn starts(program: &Path, version: Version) -> bool {
    let checked = tokio::process::Command::new(program).arg("check").stdin(Stdio::null()).kill_on_drop(true).output();
    let Ok(Ok(done)) = tokio::time::timeout(CHECK_PATIENCE, checked).await else { return false };

    done.status.success() && String::from_utf8_lossy(&done.stdout).trim() == String::from(version)
}

/// A new program that was started and does not yet run, with the one it came from.
#[derive(Clone, Debug, Deserialize, Serialize)]
pub struct Trial {
    /// The version that is tried.
    pub to: Version,
    /// The version before it.
    pub from: Version,
    /// Where that one lies.
    pub from_path: PathBuf,
    /// The digest of it as it was.
    pub from_digest: Digest,
}

impl Trial {
    /// The file it is kept in, outside the folder of the journal, so the program that goes back reads it too.
    pub const FILE: &'static str = "trial.json";

    /// The trial from this version of the program at this path to the new one; none when the old one cannot be read.
    pub fn of(to: Version, from: Version, from_path: PathBuf) -> Option<Self> {
        let from_digest = Digest::of(&fs::read(&from_path).ok()?);

        Some(Self { to, from, from_path, from_digest })
    }

    /// The program to go back to; none when its version is below the lowest allowed or its file is not as it was.
    pub fn back(&self, lowest: Version) -> Option<&Path> {
        let is_unchanged = fs::read(&self.from_path).is_ok_and(|bytes| Digest::of(&bytes) == self.from_digest);

        (self.from >= lowest && is_unchanged).then_some(self.from_path.as_path())
    }
}

/// Takes the folders of other versions away, all but the two that are named.
pub fn keep_only(folder: &Folder, versions: [Version; 2]) {
    let Ok(entries) = fs::read_dir(folder.file(PROGRAMS_FOLDER)) else { return };

    for entry in entries.flatten() {
        let other = entry.file_name().into_string().ok().and_then(|name| Version::try_from(name).ok());

        if other.is_some_and(|other| !versions.contains(&other)) {
            fs::remove_dir_all(entry.path()).ok();
        }
    }
}

/// Makes the link in the home of the user lead to the program, in one step; a link that leads elsewhere than into the
/// folder of the program is left.
pub fn lead_to(link: &Path, folder: &Folder, program: &Path) {
    if !fs::read_link(link).is_ok_and(|target| target.starts_with(folder.path())) {
        return;
    }

    let next = link.with_extension("next");

    fs::remove_file(&next).ok();

    if std::os::unix::fs::symlink(program, &next).is_ok() {
        fs::rename(&next, link).ok();
    }
}
