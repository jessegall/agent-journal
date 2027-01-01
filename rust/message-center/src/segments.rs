//! Sequential reading of a stream's retained recovery segments.

use crate::{RecordFile, RecoveryKey, STREAM_SEGMENTS};
use std::io;
use std::path::{Path, PathBuf};

/// Reads retained segments in order and checks their source positions.
pub struct SegmentReader {
    folder: PathBuf,
    key: RecoveryKey,
    current: Option<RecordFile>,
    next: u64,
    position: Option<u64>,
    confirmed: u64,
}

impl SegmentReader {
    /// Opens the oldest retained segment, allowing only an acknowledged missing prefix.
    pub fn open(folder: &Path, confirmed: u64) -> io::Result<Self> {
        let key = RecoveryKey::load(&folder.join("key"))?;
        let mut numbers = Vec::new();
        for entry in std::fs::read_dir(folder)? {
            let name = entry?.file_name();
            let name = name.to_str().ok_or(io::ErrorKind::InvalidData)?;
            if name == "key" || name == "receipt" {
                continue;
            }
            let suffix = name.strip_prefix("segment-").ok_or(io::ErrorKind::InvalidData)?;
            if suffix.len() != 16 {
                return Err(io::ErrorKind::InvalidData.into());
            }
            let number = u64::from_str_radix(suffix, 16).map_err(|_| io::ErrorKind::InvalidData)?;
            numbers.push(number);
            if numbers.len() > STREAM_SEGMENTS {
                return Err(io::ErrorKind::InvalidData.into());
            }
        }
        numbers.sort_unstable();
        for pair in numbers.windows(2) {
            if pair.first().and_then(|first| first.checked_add(1)) != pair.get(1).copied() {
                return Err(io::ErrorKind::InvalidData.into());
            }
        }
        let next = numbers.first().copied().unwrap_or(0);
        if next > 0 && confirmed == 0 {
            return Err(io::ErrorKind::InvalidData.into());
        }
        Ok(Self { folder: folder.to_path_buf(), key, current: None, next, position: None, confirmed })
    }

    /// The number of the segment that is read next.
    pub(crate) fn number(&self) -> u64 {
        self.next
    }

    /// Allows a gap up to a position the receiver confirmed since this reader was opened.
    pub(crate) fn confirm(&mut self, position: u64) {
        self.confirmed = self.confirmed.max(position);
    }

    /// Reads the next fragment, or none when the next segment is not available yet.
    pub fn next_fragment(&mut self) -> io::Result<Option<(u64, bool, Vec<u8>)>> {
        loop {
            if self.current.is_none() {
                let path = self.folder.join(format!("segment-{:016x}", self.next));
                self.current = match RecordFile::open(&path, &self.key) {
                    Ok(file) => Some(file),
                    Err(error) if error.kind() == io::ErrorKind::NotFound => return Ok(None),
                    Err(error) => return Err(error),
                };
            }
            let current = self.current.as_mut().ok_or(io::ErrorKind::InvalidData)?;
            let read = match current.next_fragment() {
                // A segment with a torn tail was left behind when the next one was started.
                Err(_) if self.folder.join(format!("segment-{:016x}", self.next.saturating_add(1))).exists() => None,
                read => read?,
            };
            match read {
                Some((end, complete, bytes)) => {
                    let start = end.checked_sub(bytes.len() as u64).ok_or(io::ErrorKind::InvalidData)?;
                    if self.position.is_some_and(|position| end <= position) {
                        continue;
                    }
                    // Only what the receiver confirmed may be missing.
                    if self.position != Some(start) && start > self.confirmed {
                        return Err(io::ErrorKind::InvalidData.into());
                    }
                    self.position = Some(end);
                    return Ok(Some((end, complete, bytes)));
                }
                None => {
                    self.current = None;
                    self.next = self.next.checked_add(1).ok_or(io::ErrorKind::InvalidData)?;
                }
            }
        }
    }
}
