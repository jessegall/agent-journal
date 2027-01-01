use rustix::fs::{Mode, OFlags, open, openat};
use std::fs::File;
use std::io::{self, Read};
use std::path::Path;

use artifact_viewer::token::digest;

const LONGEST_SCREEN: u64 = 5 * 1024 * 1024;
const RELEASE_ALPHABET: &[u8] = b"0123456789abcdefghjkmnpqrstvwxyz";

/// A file of a copy the viewer gives: the screen at a position, or the playing file.
#[derive(Clone, Copy)]
pub enum Frozen {
    Screen(i32),
    Playing,
}

impl Frozen {
    /// Its name in the folder of the copy; none for a position no copy has.
    fn name(self) -> Option<String> {
        match self {
            Self::Screen(position) => (1..=60).contains(&position).then(|| position.to_string()),
            Self::Playing => Some("play".to_owned()),
        }
    }
}

pub fn read(root: &Path, release: &str, frozen: Frozen, length: u64, expected: &str) -> io::Result<Vec<u8>> {
    if release.len() != 26
        || !release.bytes().all(|byte| RELEASE_ALPHABET.contains(&byte))
        || !(1..=LONGEST_SCREEN).contains(&length)
    {
        return Err(io::ErrorKind::InvalidData.into());
    }

    let Some(name) = frozen.name() else { return Err(io::ErrorKind::InvalidData.into()) };

    let directories = OFlags::RDONLY | OFlags::DIRECTORY | OFlags::NOFOLLOW | OFlags::CLOEXEC;
    let root = open(root, directories, Mode::empty())?;
    let release = openat(&root, release, directories, Mode::empty())?;
    let flags = OFlags::RDONLY | OFlags::NOFOLLOW | OFlags::NONBLOCK | OFlags::CLOEXEC;
    let file = File::from(openat(&release, name, flags, Mode::empty())?);
    let metadata = file.metadata()?;
    if !metadata.is_file() || metadata.len() != length {
        return Err(io::ErrorKind::InvalidData.into());
    }

    let mut bytes = Vec::with_capacity(length as usize + 1);
    file.take(length + 1).read_to_end(&mut bytes)?;
    if bytes.len() as u64 != length || digest(&bytes) != expected {
        return Err(io::ErrorKind::InvalidData.into());
    }

    Ok(bytes)
}

#[cfg(test)]
mod tests {
    use super::*;
    use std::{fs, os::unix::fs::symlink};

    const RELEASE: &str = "01abcdefghjkmnpqrstvwxyz01";

    #[test]
    fn reads_only_the_regular_file_with_the_expected_contents() -> io::Result<()> {
        let directory = std::env::temp_dir().join(artifact_viewer::token::random()?);
        fs::create_dir_all(directory.join(RELEASE))?;
        let result = (|| {
            let screen = directory.join(RELEASE).join("1");
            let bytes = b"<p>Shared</p>";
            let hash = digest(bytes);
            fs::write(&screen, bytes)?;
            assert_eq!(read(&directory, RELEASE, Frozen::Screen(1), bytes.len() as u64, &hash)?, bytes);
            assert!(read(&directory, RELEASE, Frozen::Screen(1), bytes.len() as u64, &digest(b"other")).is_err());
            assert!(read(&directory, RELEASE, Frozen::Screen(1), 1, &hash).is_err());
            symlink(&screen, directory.join(RELEASE).join("2"))?;
            assert!(read(&directory, RELEASE, Frozen::Screen(2), bytes.len() as u64, &hash).is_err());
            fs::write(directory.join(RELEASE).join("play"), bytes)?;
            assert_eq!(read(&directory, RELEASE, Frozen::Playing, bytes.len() as u64, &hash)?, bytes);
            assert!(read(&directory, RELEASE, Frozen::Screen(0), bytes.len() as u64, &hash).is_err());
            Ok(())
        })();
        fs::remove_dir_all(&directory)?;
        result
    }
}
