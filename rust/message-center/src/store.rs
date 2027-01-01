//! The recovery folder of one stream, changed only by the stream's own writer.

use crate::{DiskLedger, RecordFile, RecoveryKey, SegmentPermit, SegmentReader, StreamLedger};
use std::collections::VecDeque;
use std::io;
use std::os::unix::fs::{FileExt, OpenOptionsExt};
use std::path::{Path, PathBuf};

/// What became of one fragment.
#[derive(Debug, PartialEq, Eq)]
pub(crate) enum Wrote {
    /// It is on disk.
    Stored,
    /// A limit is reached and no segment may go.
    Limit,
    /// The disk refused it.
    Failed,
}

struct Segment {
    number: u64,
    end: u64,
    permit: Option<SegmentPermit>,
}

/// A segment found on disk when the program started.
pub(crate) struct Found {
    number: u64,
    end: u64,
    order: Option<u64>,
}

struct Writing {
    number: u64,
    end: u64,
    file: RecordFile,
    permit: Option<SegmentPermit>,
}

/// The segments and the receipt of one stream.
pub(crate) struct Store {
    folder: PathBuf,
    ledger: StreamLedger,
    sealed: VecDeque<Segment>,
    writing: Option<Writing>,
    next: u64,
    confirmed: u64,
    cursor: Option<SegmentReader>,
}

fn name(number: u64) -> String {
    format!("segment-{number:016x}")
}

impl Store {
    /// Makes the folder, the key and the receipt of a new stream.
    pub(crate) fn create(folder: PathBuf, ledger: StreamLedger) -> io::Result<Self> {
        std::fs::create_dir(&folder)?;
        if let Err(error) = RecoveryKey::create(&folder.join("key")).and_then(|_| write_receipt(&folder, 0)) {
            let _ = std::fs::remove_dir_all(&folder);
            return Err(error);
        }
        Ok(Self { folder, ledger, sealed: VecDeque::new(), writing: None, next: 0, confirmed: 0, cursor: None })
    }

    /// The last position the receiver confirmed.
    pub(crate) fn confirmed(&self) -> u64 {
        self.confirmed
    }

    /// The last position that stands on disk or was confirmed.
    pub(crate) fn durable(&self) -> u64 {
        let writing = self.writing.as_ref().map_or(0, |writing| writing.end);
        // A segment nobody can read ends at no known position.
        let sealed = self.sealed.iter().map(|segment| segment.end).filter(|end| *end != u64::MAX).max().unwrap_or(0);
        self.confirmed.max(writing).max(sealed)
    }

    /// Writes one fragment, turning to a new segment when the current one is full.
    pub(crate) fn write(&mut self, end: u64, complete: bool, bytes: &[u8]) -> Wrote {
        if self.writing.as_ref().is_some_and(|writing| !writing.file.fits(bytes.len())) {
            self.seal();
        }
        if self.writing.is_none() {
            let Some(permit) = self.ledger.try_reserve() else { return Wrote::Limit };
            let path = self.folder.join(name(self.next));
            let order = self.ledger.next_order();
            match RecoveryKey::load(&self.folder.join("key"))
                .and_then(|key| RecordFile::create_ordered(&path, &key, order))
            {
                Ok(file) => {
                    self.writing = Some(Writing { number: self.next, end: 0, file, permit: Some(permit) });
                    self.next = self.next.saturating_add(1);
                }
                Err(_) => {
                    let _ = std::fs::remove_file(path);
                    self.ledger.release(Some(permit));
                    return Wrote::Failed;
                }
            }
        }
        let Some(writing) = self.writing.as_mut() else { return Wrote::Failed };
        if writing.file.append_part(end, complete, bytes).is_ok() {
            writing.end = end;
            return Wrote::Stored;
        }
        let _ = writing.file.cut_tail();
        self.seal();
        Wrote::Failed
    }

    /// Closes the current segment, removing it at once when it holds nothing.
    pub(crate) fn seal(&mut self) {
        let Some(writing) = self.writing.take() else { return };
        if writing.file.is_empty() && std::fs::remove_file(self.folder.join(name(writing.number))).is_ok() {
            self.next = writing.number;
            self.ledger.release(writing.permit);
            return;
        }
        self.sealed.push_back(Segment { number: writing.number, end: writing.end, permit: writing.permit });
        self.prune();
    }

    /// Removes the segments the receiver confirmed whole, oldest first.
    fn prune(&mut self) {
        while self.sealed.front().is_some_and(|segment| segment.end <= self.confirmed) {
            let Some(segment) = self.sealed.pop_front() else { return };
            if std::fs::remove_file(self.folder.join(name(segment.number))).is_err() {
                self.sealed.push_front(segment);
                return;
            }
            self.ledger.release(segment.permit);
        }
    }

    /// Stores a confirmed position that the caller knows to end a line.
    pub(crate) fn confirm(&mut self, position: u64) -> io::Result<()> {
        write_receipt(&self.folder, position)?;
        self.confirmed = position;
        if let Some(cursor) = self.cursor.as_mut() {
            cursor.confirm(position);
        }
        self.prune();
        Ok(())
    }

    /// Whether a line on disk ends at this position.
    pub(crate) fn has_line_end(&self, position: u64) -> io::Result<bool> {
        let mut records = SegmentReader::open(&self.folder, self.confirmed)?;
        while let Some((end, complete, _)) = records.next_fragment()? {
            if end >= position {
                return Ok(complete && end == position);
            }
        }
        Ok(false)
    }

    /// Starts reading for a new receiver, refusing a folder that cannot be read.
    pub(crate) fn rewind(&mut self) -> io::Result<()> {
        self.cursor = None;
        self.cursor = Some(SegmentReader::open(&self.folder, self.confirmed)?);
        Ok(())
    }

    /// Reads the first fragment on disk that ends after this position.
    pub(crate) fn read_after(&mut self, after: u64) -> io::Result<Option<(u64, bool, Vec<u8>)>> {
        let first = self
            .sealed
            .front()
            .map(|segment| segment.number)
            .or_else(|| self.writing.as_ref().map(|writing| writing.number));
        // The segment the reader stood at may have been confirmed and removed.
        if self.cursor.as_ref().is_none_or(|cursor| first.is_some_and(|first| cursor.number() < first)) {
            self.rewind()?;
        }
        let Some(cursor) = self.cursor.as_mut() else { return Ok(None) };
        while let Some((end, complete, bytes)) = cursor.next_fragment()? {
            if end > after {
                return Ok(Some((end, complete, bytes)));
            }
        }
        // A reader that ran past the last segment starts over for what is written later.
        self.cursor = None;
        Ok(None)
    }
}

/// Writes the receipt over itself, which needs no new room on a full disk.
fn write_receipt(folder: &Path, position: u64) -> io::Result<()> {
    let file = std::fs::OpenOptions::new()
        .write(true)
        .create(true)
        .truncate(false)
        .mode(0o600)
        .open(folder.join("receipt"))?;
    file.write_all_at(&position.to_be_bytes(), 0)?;
    file.sync_all()
}

/// Reads the last stored receipt, or zero when none exists.
fn read_receipt(folder: &Path) -> io::Result<u64> {
    match std::fs::read(folder.join("receipt")) {
        Ok(bytes) => Ok(u64::from_be_bytes(bytes.try_into().map_err(|_| io::ErrorKind::InvalidData)?)),
        Err(error) if error.kind() == io::ErrorKind::NotFound => Ok(0),
        Err(error) => Err(error),
    }
}

/// Reads one segment as a start finds it, or none when its header was never finished.
fn found(path: &Path, number: u64, key: Option<&RecoveryKey>) -> io::Result<Option<Found>> {
    if std::fs::metadata(path)?.len() < 60 {
        return Ok(None);
    }
    let Some(Ok(mut records)) = key.map(|key| RecordFile::open(path, key)) else {
        return Ok(Some(Found { number, end: u64::MAX, order: None }));
    };
    let order = Some(records.order());
    let mut end = 0;
    while let Ok(Some((position, _, _))) = records.next_fragment() {
        end = position;
    }
    Ok(Some(Found { number, end, order }))
}

/// Whether a segment was written by the earlier prototype.
fn is_old(path: &Path) -> bool {
    let mut magic = [0; 4];
    let read = std::fs::File::open(path).and_then(|file| file.read_exact_at(&mut magic, 0));
    read.is_ok() && magic.starts_with(b"JMC") && &magic != b"JMC2"
}

/// Reads every stream left on disk and counts its segments into both limits, oldest first.
pub(crate) fn recover(recovery: &Path, ledger: &DiskLedger) -> io::Result<Vec<(String, Store)>> {
    let mut streams = Vec::new();
    let mut segments = Vec::new();
    let mut refused = false;
    let folders = match std::fs::read_dir(recovery) {
        Ok(folders) => folders,
        Err(error) if error.kind() == io::ErrorKind::NotFound => return Ok(Vec::new()),
        Err(error) => return Err(error),
    };
    'folders: for folder in folders {
        let folder = folder?;
        if !folder.file_type()?.is_dir() {
            continue;
        }
        let Ok(id) = folder.file_name().into_string() else { continue };
        let folder = folder.path();
        let mut numbers = Vec::new();
        for entry in std::fs::read_dir(&folder)? {
            let entry = entry?;
            let Some(number) = entry
                .file_name()
                .to_str()
                .and_then(|name| name.strip_prefix("segment-"))
                .and_then(|number| u64::from_str_radix(number, 16).ok())
            else {
                continue;
            };
            if is_old(&entry.path()) {
                refused = true;
                continue 'folders;
            }
            numbers.push(number);
        }
        numbers.sort_unstable();
        let key = RecoveryKey::load(&folder.join("key")).ok();
        let mut next = 0;
        for number in numbers {
            let path = folder.join(name(number));
            match found(&path, number, key.as_ref())? {
                Some(segment) => {
                    next = number.saturating_add(1);
                    segments.push((streams.len(), segment));
                }
                None => std::fs::remove_file(path)?,
            }
        }
        let confirmed = read_receipt(&folder).unwrap_or(0);
        let store = Store {
            folder,
            ledger: ledger.stream(),
            sealed: VecDeque::new(),
            writing: None,
            next,
            confirmed,
            cursor: None,
        };
        streams.push((id, store));
    }
    segments.sort_by_key(|(_, segment)| (segment.order.unwrap_or(u64::MAX), segment.number));
    for (stream, segment) in segments {
        if let Some(order) = segment.order {
            ledger.passed(order);
        }
        let Some((_, store)) = streams.get_mut(stream) else { continue };
        let permit = store.ledger.try_reserve();
        store.sealed.push_back(Segment { number: segment.number, end: segment.end, permit });
    }
    for (_, store) in &mut streams {
        store.sealed.make_contiguous().sort_by_key(|segment| segment.number);
        store.prune();
    }
    if refused {
        eprintln!("message-center: recovery files in an older format are refused and left alone");
    }
    Ok(streams)
}
