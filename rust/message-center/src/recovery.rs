//! Sealed, ordered records for one answer.

use ring::rand::SecureRandom;
use ring::{aead, hkdf, hmac, rand};
use std::io::{self, Read, Write};
use std::os::unix::fs::OpenOptionsExt;
use std::path::Path;

/// A private key which remains on the recovery volume.
pub struct RecoveryKey([u8; 32]);

impl RecoveryKey {
    /// Creates a new private key without replacing an existing one.
    pub fn create(path: &Path) -> io::Result<Self> {
        let mut bytes = [0; 32];
        rand::SystemRandom::new().fill(&mut bytes).map_err(|_| io::ErrorKind::Other)?;
        let mut file = std::fs::OpenOptions::new().write(true).create_new(true).mode(0o600).open(path)?;
        file.write_all(&bytes)?;
        file.sync_all()?;
        Ok(Self(bytes))
    }

    /// Reads an existing key and refuses a missing or damaged key.
    pub fn load(path: &Path) -> io::Result<Self> {
        let mut file = std::fs::File::open(path)?;
        let mut bytes = [0; 32];
        file.read_exact(&mut bytes)?;
        let mut extra = [0; 1];
        if file.read(&mut extra)? != 0 {
            return Err(io::ErrorKind::InvalidData.into());
        }
        Ok(Self(bytes))
    }

    /// Derives the key of one recovery file.
    fn recovery(&self, salt: &[u8; 16], order: u64) -> io::Result<Recovery> {
        Recovery::new(&self.0, salt, order)
    }
}

/// A file-specific key for sealing records in sequence.
struct Recovery {
    key: aead::LessSafeKey,
    order: u64,
}

/// A sequential recovery file which is never appended after a damaged tail.
pub struct RecordFile {
    file: std::fs::File,
    recovery: Recovery,
    sequence: u64,
    written: u64,
    order: u64,
    writable: bool,
    readable: bool,
}

impl RecordFile {
    /// Creates a file with a new random salt and no records.
    pub fn create(path: &Path, key: &RecoveryKey) -> io::Result<Self> {
        Self::create_ordered(path, key, 0)
    }

    /// Creates a file carrying its global creation order.
    pub fn create_ordered(path: &Path, key: &RecoveryKey, order: u64) -> io::Result<Self> {
        let mut salt = [0; 16];
        rand::SystemRandom::new().fill(&mut salt).map_err(|_| io::ErrorKind::Other)?;
        let recovery = key.recovery(&salt, order)?;
        let mut file = std::fs::OpenOptions::new().read(true).write(true).create_new(true).mode(0o600).open(path)?;
        let mut header = [0; 28];
        header[..4].copy_from_slice(b"JMC2");
        header[4..12].copy_from_slice(&order.to_be_bytes());
        header[12..].copy_from_slice(&salt);
        let signing = hmac::Key::new(hmac::HMAC_SHA256, &key.0);
        file.write_all(&header)?;
        file.write_all(hmac::sign(&signing, &header).as_ref())?;
        file.sync_all()?;
        Ok(Self { file, recovery, sequence: 0, written: 60, order, writable: true, readable: false })
    }

    /// Opens a file at its first record, refusing a missing header.
    pub fn open(path: &Path, key: &RecoveryKey) -> io::Result<Self> {
        let mut file = std::fs::OpenOptions::new().read(true).open(path)?;
        let mut header = [0; 28];
        file.read_exact(&mut header)?;
        if header.get(..4) != Some(b"JMC2") {
            return Err(io::ErrorKind::InvalidData.into());
        }
        let mut signature = [0; 32];
        file.read_exact(&mut signature)?;
        let signing = hmac::Key::new(hmac::HMAC_SHA256, &key.0);
        hmac::verify(&signing, &header, &signature).map_err(|_| io::ErrorKind::InvalidData)?;
        let mut order = [0; 8];
        order.copy_from_slice(header.get(4..12).ok_or(io::ErrorKind::InvalidData)?);
        let order = u64::from_be_bytes(order);
        let mut salt = [0; 16];
        salt.copy_from_slice(header.get(12..).ok_or(io::ErrorKind::InvalidData)?);
        let written = file.metadata()?.len();
        Ok(Self {
            file,
            recovery: key.recovery(&salt, order)?,
            sequence: 0,
            written,
            order,
            writable: false,
            readable: true,
        })
    }

    /// Returns the segment's recorded global creation order.
    pub fn order(&self) -> u64 {
        self.order
    }

    /// Validates a completed file and creates a fresh file for the next frames.
    pub fn continue_in(path: &Path, next: &Path, key: &RecoveryKey, stream: u64) -> io::Result<(Self, u64)> {
        let mut previous = Self::open(path, key)?;
        let mut position = 0;
        while let Some(frame) = previous.next_frame()? {
            if frame.stream != stream || frame.position <= position {
                return Err(io::ErrorKind::InvalidData.into());
            }
            position = frame.position;
        }
        Ok((Self::create(next, key)?, position))
    }

    /// Keeps the authenticated prefix of a cut-off file and starts a fresh segment.
    pub fn continue_after_cutoff(path: &Path, next: &Path, key: &RecoveryKey, stream: u64) -> io::Result<(Self, u64)> {
        let mut previous = Self::open(path, key)?;
        let mut position = 0;
        loop {
            match previous.next_frame() {
                Ok(Some(frame)) if frame.stream == stream && frame.position > position => position = frame.position,
                Ok(None) => break,
                Err(error)
                    if position > 0
                        && matches!(error.kind(), io::ErrorKind::UnexpectedEof | io::ErrorKind::InvalidData) =>
                {
                    break;
                }
                Err(error) => return Err(error),
                _ => return Err(io::ErrorKind::InvalidData.into()),
            }
        }
        Ok((Self::create(next, key)?, position))
    }

    /// Appends and syncs one bounded record.
    pub fn append(&mut self, data: &[u8]) -> io::Result<()> {
        if !self.writable || data.len() > super::FRAME_LIMIT {
            return Err(io::ErrorKind::InvalidData.into());
        }
        let next = self.sequence.checked_add(1).ok_or(io::ErrorKind::InvalidData)?;
        let mut sealed = Vec::with_capacity(data.len() + 16);
        sealed.extend_from_slice(data);
        self.recovery.seal(self.sequence, &mut sealed)?;
        let length = u32::try_from(sealed.len()).map_err(|_| io::ErrorKind::InvalidData)?;
        let written = self.written.checked_add(u64::from(length) + 4).ok_or(io::ErrorKind::InvalidData)?;
        self.writable = false;
        self.file.write_all(&length.to_be_bytes())?;
        self.file.write_all(&sealed)?;
        self.file.sync_data()?;
        self.sequence = next;
        self.written = written;
        self.writable = true;
        Ok(())
    }

    /// Commits a frame together with its source position.
    pub fn append_frame(&mut self, frame: &super::Frame) -> io::Result<()> {
        let value = serde_json::json!({
            "stream": frame.stream,
            "position": frame.position,
            "event": frame.event,
        });
        let bytes = serde_json::to_vec(&value).map_err(|_| io::ErrorKind::InvalidData)?;
        self.append(&bytes)
    }

    /// Commits a bounded byte fragment and its line boundary.
    pub fn append_fragment(&mut self, fragment: &super::Fragment) -> io::Result<()> {
        self.append_part(fragment.position, fragment.complete, &fragment.bytes)
    }

    /// Commits the bytes of a fragment that ends at this source position.
    pub(crate) fn append_part(&mut self, position: u64, complete: bool, data: &[u8]) -> io::Result<()> {
        if data.len() > super::FRAGMENT_BYTES {
            return Err(io::ErrorKind::InvalidData.into());
        }
        let mut bytes = Vec::with_capacity(data.len() + 9);
        bytes.extend_from_slice(&position.to_be_bytes());
        bytes.push(u8::from(complete));
        bytes.extend_from_slice(data);
        self.append(&bytes)
    }

    /// Cuts off what a failed append left behind the last committed record.
    pub(crate) fn cut_tail(&self) -> io::Result<()> {
        self.file.set_len(self.written)
    }

    /// Whether no record was committed to this file yet.
    pub(crate) fn is_empty(&self) -> bool {
        self.sequence == 0
    }

    /// Whether a complete fragment fits within one reserved segment.
    pub fn fits_fragment(&self, fragment: &super::Fragment) -> bool {
        self.fits(fragment.bytes.len())
    }

    /// Whether a fragment of this many bytes fits.
    pub(crate) fn fits(&self, length: usize) -> bool {
        let bytes = length as u64 + 9 + 16 + 4;
        self.written.checked_add(bytes).is_some_and(|total| total <= super::SEGMENT_BYTES as u64)
    }

    /// Reads the next authenticated record, or none at a clean end.
    pub fn next_record(&mut self) -> io::Result<Option<Vec<u8>>> {
        self.next_record_limited(super::FRAME_LIMIT)
    }

    /// Reads one record while refusing a length beyond the caller's buffer limit.
    fn next_record_limited(&mut self, maximum: usize) -> io::Result<Option<Vec<u8>>> {
        if !self.readable {
            return Err(io::ErrorKind::InvalidData.into());
        }
        let mut length = [0; 4];
        let count = self.file.read(&mut length[..1])?;
        if count == 0 {
            return Ok(None);
        }
        self.readable = false;
        self.file.read_exact(&mut length[1..])?;
        let length = u32::from_be_bytes(length) as usize;
        if !(16..=maximum + 16).contains(&length) {
            return Err(io::ErrorKind::InvalidData.into());
        }
        let mut sealed = vec![0; length];
        self.file.read_exact(&mut sealed)?;
        let plain = self.recovery.open(self.sequence, &mut sealed)?.to_vec();
        self.sequence = self.sequence.checked_add(1).ok_or(io::ErrorKind::InvalidData)?;
        self.readable = true;
        Ok(Some(plain))
    }

    /// Reads the next committed frame and its source position.
    pub fn next_frame(&mut self) -> io::Result<Option<super::Frame>> {
        let Some(bytes) = self.next_record()? else { return Ok(None) };
        self.readable = false;
        let mut value: serde_json::Value = serde_json::from_slice(&bytes).map_err(|_| io::ErrorKind::InvalidData)?;
        let stream = value.get("stream").and_then(serde_json::Value::as_u64).ok_or(io::ErrorKind::InvalidData)?;
        let position = value.get("position").and_then(serde_json::Value::as_u64).ok_or(io::ErrorKind::InvalidData)?;
        let event =
            value.as_object_mut().and_then(|object| object.remove("event")).ok_or(io::ErrorKind::InvalidData)?;
        self.readable = true;
        Ok(Some(super::Frame { stream, position, event }))
    }

    /// Reads one authenticated byte fragment and its line boundary.
    pub fn next_fragment(&mut self) -> io::Result<Option<(u64, bool, Vec<u8>)>> {
        let Some(bytes) = self.next_record_limited(super::FRAGMENT_BYTES + 9)? else { return Ok(None) };
        self.readable = false;
        let position: [u8; 8] =
            bytes.get(..8).ok_or(io::ErrorKind::InvalidData)?.try_into().map_err(|_| io::ErrorKind::InvalidData)?;
        let complete = match bytes.get(8) {
            Some(0) => false,
            Some(1) => true,
            _ => return Err(io::ErrorKind::InvalidData.into()),
        };
        let data = bytes.get(9..).ok_or(io::ErrorKind::InvalidData)?;
        if data.is_empty() || data.len() > super::FRAGMENT_BYTES || complete != (data.last() == Some(&b'\n')) {
            return Err(io::ErrorKind::InvalidData.into());
        }
        self.readable = true;
        Ok(Some((u64::from_be_bytes(position), complete, data.to_vec())))
    }
}

impl Recovery {
    /// Derives the file key from its random salt and the private master key.
    fn new(master: &[u8; 32], salt: &[u8; 16], order: u64) -> io::Result<Self> {
        let salt = hkdf::Salt::new(hkdf::HKDF_SHA256, salt);
        let pseudorandom = salt.extract(master);
        let info = [b"journal message center recovery".as_slice()];
        let material = pseudorandom.expand(&info, &aead::AES_256_GCM).map_err(|_| io::ErrorKind::InvalidData)?;
        let mut key = [0; 32];
        material.fill(&mut key).map_err(|_| io::ErrorKind::InvalidData)?;
        let unbound = aead::UnboundKey::new(&aead::AES_256_GCM, &key).map_err(|_| io::ErrorKind::InvalidData)?;
        Ok(Self { key: aead::LessSafeKey::new(unbound), order })
    }

    /// Seals a record at a sequence number that is unique within this file.
    fn seal(&self, sequence: u64, bytes: &mut Vec<u8>) -> io::Result<()> {
        self.key
            .seal_in_place_append_tag(nonce(sequence), aead::Aad::from(self.order.to_be_bytes()), bytes)
            .map_err(|_| io::ErrorKind::InvalidData.into())
    }

    /// Opens a record or refuses damaged data.
    fn open<'a>(&self, sequence: u64, bytes: &'a mut [u8]) -> io::Result<&'a [u8]> {
        self.key
            .open_in_place(nonce(sequence), aead::Aad::from(self.order.to_be_bytes()), bytes)
            .map(|value| &*value)
            .map_err(|_| io::ErrorKind::InvalidData.into())
    }
}

fn nonce(sequence: u64) -> aead::Nonce {
    let mut bytes = [0; 12];
    bytes[4..].copy_from_slice(&sequence.to_be_bytes());
    aead::Nonce::assume_unique_for_key(bytes)
}
