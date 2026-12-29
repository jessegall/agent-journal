//! The files `PUT /program` carries after its signed text: for each a line `name length`, then that many bytes.

use std::collections::BTreeMap;

use crate::Refusal;

/// The most files one request carries.
const MOST_FILES: usize = 64;

/// The most bytes of the line before a file.
const MOST_LINE_BYTES: usize = 160;

/// Reads the files by their names, refused when a name is given twice or could name a place elsewhere.
pub fn read_files(mut bytes: &[u8]) -> Result<BTreeMap<&str, &[u8]>, Refusal> {
    let mut files = BTreeMap::new();

    while !bytes.is_empty() {
        let end = bytes.iter().take(MOST_LINE_BYTES).position(|byte| *byte == b'\n').ok_or(Refusal::Malformed)?;
        let (line, rest) = bytes.split_at_checked(end).ok_or(Refusal::Malformed)?;
        let rest = rest.get(1..).ok_or(Refusal::Malformed)?;
        let line = std::str::from_utf8(line).map_err(|_| Refusal::Malformed)?;
        let (name, length) = line.split_once(' ').ok_or(Refusal::Malformed)?;
        let length = length.parse().map_err(|_| Refusal::Malformed)?;
        let (file, rest) = rest.split_at_checked(length).ok_or(Refusal::Malformed)?;

        if !is_plain(name) || files.len() == MOST_FILES || files.insert(name, file).is_some() {
            return Err(Refusal::Malformed);
        }

        bytes = rest;
    }

    Ok(files)
}

/// Whether the name is one of a file in the same folder.
fn is_plain(name: &str) -> bool {
    !name.is_empty()
        && !name.starts_with('.')
        && name.bytes().all(|byte| byte.is_ascii_alphanumeric() || matches!(byte, b'.' | b'-' | b'_'))
}
