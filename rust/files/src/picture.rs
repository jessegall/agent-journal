//! What the first bytes of a picture say: its type and how many points it has.

/// The most points of a picture that is shown: a small file can unpack to far more than a page can hold.
const POINTS_MOST: u64 = 50_000_000;

/// How each picture that is shown begins, with its type.
const PICTURES: [(&[u8], &str); 4] = [
    (b"\x89PNG\r\n\x1a\n", "image/png"),
    (b"\xff\xd8\xff", "image/jpeg"),
    (b"GIF87a", "image/gif"),
    (b"GIF89a", "image/gif"),
];

/// The type of the picture, by how it begins; none for anything else.
pub(crate) fn media_of(bytes: &[u8]) -> Option<&'static str> {
    PICTURES.iter().find(|(start, _)| bytes.starts_with(start)).map(|(_, media)| *media)
}

/// Whether a page can hold the picture; none when it does not say its size.
pub(crate) fn can_be_shown(bytes: &[u8]) -> Option<bool> {
    let (width, height) = match media_of(bytes)? {
        "image/png" => (long_at(bytes, 16)?, long_at(bytes, 20)?),
        "image/gif" => (turned_short_at(bytes, 6)?, turned_short_at(bytes, 8)?),
        _ => size_of_jpeg(bytes)?,
    };

    Some(width * height <= POINTS_MOST)
}

/// The width and height of a JPEG, which stand in the first part that begins a frame.
fn size_of_jpeg(bytes: &[u8]) -> Option<(u64, u64)> {
    let mut place = 2;

    loop {
        if *bytes.get(place)? != 0xff {
            return None;
        }

        match *bytes.get(place + 1)? {
            // Filling before a mark.
            0xff => place += 1,
            0xc0..=0xc3 | 0xc5..=0xc7 | 0xc9..=0xcb | 0xcd..=0xcf => {
                return Some((u64::from(short_at(bytes, place + 7)?), u64::from(short_at(bytes, place + 5)?)));
            }
            _ => place += 2 + usize::from(short_at(bytes, place + 2)?),
        }
    }
}

fn short_at(bytes: &[u8], place: usize) -> Option<u16> {
    Some(u16::from_be_bytes(bytes.get(place..place + 2)?.try_into().ok()?))
}

/// A GIF writes the last byte of a number first.
fn turned_short_at(bytes: &[u8], place: usize) -> Option<u64> {
    Some(u64::from(short_at(bytes, place)?.swap_bytes()))
}

fn long_at(bytes: &[u8], place: usize) -> Option<u64> {
    Some(u64::from(u32::from_be_bytes(bytes.get(place..place + 4)?.try_into().ok()?)))
}
