//! The four words a person compares between the journal and the machine.

use std::num::NonZeroU32;

use aws_lc_rs::pbkdf2::{PBKDF2_HMAC_SHA256, derive};

use crate::{Digest, MeetingId};

/// The English list of BIP-39 (MIT, github.com/bitcoin/bips), which PHP reads too.
const LIST: &str = include_str!("../../../resources/machines/words.txt");

/// The salt both sides use, which PHP reads too.
const SALT: &[u8] = include_bytes!("../../../resources/machines/words.salt");

/// How many words the list has.
const LIST_WORDS: u16 = 2048;

/// Slow on purpose: a service that was taken over must not find a key whose words fit within the minutes of a line.
const ROUNDS: NonZeroU32 = NonZeroU32::MIN.saturating_add(99_999);

/// The four words of a first meeting, from the digests of both keys and the number of the line.
pub fn four_words(journal: &Digest, machine: &Digest, meeting: &MeetingId) -> [&'static str; 4] {
    let said = format!("{}\n{}\n{}", journal.as_str(), machine.as_str(), meeting.as_str());
    let mut bytes = [0_u8; 8];

    derive(PBKDF2_HMAC_SHA256, ROUNDS, SALT, said.as_bytes(), &mut bytes);

    let numbers = u64::from_be_bytes(bytes);

    [48, 32, 16, 0].map(|shift| word_at((numbers >> shift) as u16 % LIST_WORDS))
}

/// The word at this place of the list.
fn word_at(place: u16) -> &'static str {
    LIST.lines().nth(usize::from(place)).unwrap_or_default()
}
