//! The one folder of the program, which only its user reads. Each file is written whole and then takes its place.

use std::fs::{self, DirBuilder, File, OpenOptions};
use std::io::{self, Write};
use std::os::unix::fs::{DirBuilderExt, MetadataExt, OpenOptionsExt, PermissionsExt, symlink};
use std::path::{Path, PathBuf};
use std::time::{SystemTime, UNIX_EPOCH};

use serde::Serialize;
use serde::de::DeserializeOwned;

/// Who else may read or write: none.
const OTHERS: u32 = 0o077;

/// The folder inside, with all that belongs to the journal that is served. It is a link, so it is replaced in one step.
const SERVED: &str = "journal";

/// Why a file or the folder is not used.
#[derive(Debug)]
pub enum Unsafe {
    /// Another user can read it, or it belongs to somebody else, or it is no plain file or folder.
    Open(PathBuf),
    /// It cannot be read or written, or does not hold what it should.
    Broken(PathBuf),
}

impl Unsafe {
    /// The file it is about.
    pub fn path(&self) -> &Path {
        match self {
            Self::Open(path) | Self::Broken(path) => path,
        }
    }
}

/// The folder, checked to be only of this user.
#[derive(Clone, Debug)]
pub struct Folder {
    path: PathBuf,
    owner: u32,
}

impl Folder {
    /// Where the folder lives: under the settings of the user, beside the folders of other parts of the journal.
    pub fn place(settings: Option<PathBuf>, home: &Path) -> PathBuf {
        settings.filter(|path| path.is_absolute()).unwrap_or_else(|| home.join(".config")).join("journal/machine")
    }

    /// Makes the folder when it is not there, and refuses one that another user can read or owns.
    pub fn open(path: PathBuf) -> Result<Self, Unsafe> {
        let broken = |_: io::Error| Unsafe::Broken(path.clone());

        DirBuilder::new().recursive(true).mode(0o700).create(&path).map_err(broken)?;

        let found = fs::symlink_metadata(&path).map_err(broken)?;
        let owner = user_of(&path).map_err(broken)?;

        if !found.is_dir() || found.uid() != owner || found.mode() & OTHERS != 0 {
            return Err(Unsafe::Open(path));
        }

        Ok(Self { path, owner })
    }

    /// The path of the folder.
    pub fn path(&self) -> &Path {
        &self.path
    }

    /// The path of a file in it.
    pub fn file(&self, name: &str) -> PathBuf {
        self.path.join(name)
    }

    /// The folder of the journal that is served, which holds nothing while there is none.
    pub fn served(&self) -> Self {
        Self { path: self.file(SERVED), owner: self.owner }
    }

    /// Writes these files whole into a new folder, which then takes the place of the served one. When that fails, the
    /// served one stays as it was.
    pub fn serve(&self, files: &[(&str, Vec<u8>)]) -> Result<(), Unsafe> {
        let at = SystemTime::now().duration_since(UNIX_EPOCH).map_or(0, |since| since.as_nanos());
        let name = format!("{SERVED}.{at}");
        let made = Self { path: self.file(&name), owner: self.owner };
        let next = self.file(&format!("{SERVED}.next"));
        let path = self.file(SERVED);
        let broken = |_: io::Error| Unsafe::Broken(path.clone());

        DirBuilder::new().mode(0o700).create(&made.path).map_err(broken)?;

        for (file, bytes) in files {
            made.write(file, bytes)?;
        }

        remove_if_there(&next).map_err(broken)?;
        symlink(&name, &next).map_err(broken)?;
        fs::rename(&next, &path).map_err(broken)?;
        File::open(&self.path).and_then(|folder| folder.sync_all()).map_err(broken)?;
        self.remove_served_before(&name);

        Ok(())
    }

    /// Takes away the folders of what was served before. One that stays does no harm: nothing reads it.
    fn remove_served_before(&self, current: &str) {
        let before = format!("{SERVED}.");
        let Ok(entries) = fs::read_dir(&self.path) else { return };

        for entry in entries.flatten() {
            let name = entry.file_name();

            if name.to_str().is_some_and(|name| name.starts_with(&before) && name != current) {
                fs::remove_dir_all(entry.path()).ok();
            }
        }
    }

    /// The bytes of a file; none when there is none.
    pub fn read(&self, name: &str) -> Result<Option<Vec<u8>>, Unsafe> {
        let path = self.file(name);
        let found = match fs::symlink_metadata(&path) {
            Ok(found) => found,
            Err(error) if error.kind() == io::ErrorKind::NotFound => return Ok(None),
            Err(_) => return Err(Unsafe::Broken(path)),
        };

        if !found.is_file() || found.uid() != self.owner || found.mode() & OTHERS != 0 {
            return Err(Unsafe::Open(path));
        }

        fs::read(&path).map(Some).map_err(|_| Unsafe::Broken(path))
    }

    /// Writes the file whole beside the old one, which it then replaces.
    pub fn write(&self, name: &str, bytes: &[u8]) -> Result<(), Unsafe> {
        let path = self.file(name);
        let beside = self.file(&format!("{name}.new"));
        let written = || -> io::Result<()> {
            remove_if_there(&beside)?;

            let mut file = OpenOptions::new().write(true).create_new(true).mode(0o600).open(&beside)?;

            file.set_permissions(fs::Permissions::from_mode(0o600))?;
            file.write_all(bytes)?;
            file.sync_all()?;
            fs::rename(&beside, &path)?;
            File::open(&self.path)?.sync_all()
        };

        written().map_err(|_| Unsafe::Broken(path.clone()))
    }

    /// What a JSON file holds; none when there is none.
    pub fn read_json<T: DeserializeOwned>(&self, name: &str) -> Result<Option<T>, Unsafe> {
        let Some(bytes) = self.read(name)? else { return Ok(None) };

        serde_json::from_slice(&bytes).map(Some).map_err(|_| Unsafe::Broken(self.file(name)))
    }

    /// Writes a value as a JSON file.
    pub fn write_json<T: Serialize>(&self, name: &str, value: &T) -> Result<(), Unsafe> {
        let bytes = serde_json::to_vec(value).map_err(|_| Unsafe::Broken(self.file(name)))?;

        self.write(name, &bytes)
    }

    /// Takes a file away, also when it was not there.
    pub fn remove(&self, name: &str) -> Result<(), Unsafe> {
        remove_if_there(&self.file(name)).map_err(|_| Unsafe::Broken(self.file(name)))
    }

    /// Takes the folder away with all in it. A link in it is removed, and never followed.
    pub fn remove_all(self) -> Result<(), Unsafe> {
        fs::remove_dir_all(&self.path).map_err(|_| Unsafe::Broken(self.path))
    }
}

fn remove_if_there(path: &Path) -> io::Result<()> {
    match fs::remove_file(path) {
        Err(error) if error.kind() != io::ErrorKind::NotFound => Err(error),
        _ => Ok(()),
    }
}

/// The user this program runs as, read from a file it makes: the folder cannot be written by another one.
fn user_of(folder: &Path) -> io::Result<u32> {
    let probe = folder.join(format!(".probe-{}", std::process::id()));

    remove_if_there(&probe)?;

    let made = OpenOptions::new().write(true).create_new(true).mode(0o600).open(&probe)?;
    let owner = made.metadata()?.uid();

    fs::remove_file(&probe)?;

    Ok(owner)
}
