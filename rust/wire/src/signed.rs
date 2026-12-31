//! What the owner's journal signs with the order key. Nothing of a text is read before its signature held.
//!
//! The body of a signed request is the signature in base64, a line end, the text, a line end, and the bytes it carries.
//! Signed are the word of the request, a line end, and the text as it is sent.

use aws_lc_rs::signature::{ED25519, UnparsedPublicKey};
use base64::Engine as _;
use base64::engine::general_purpose::STANDARD;
use serde::Deserialize;
use serde::de::DeserializeOwned;

use crate::{Digest, MachineId, MeetingId, OwnerId, Refusal, Timestamp, Version};

/// The most bytes a signed text may have.
pub const MOST_TEXT_BYTES: usize = 64 * 1024;

/// The letters of a signature of 64 bytes in base64.
const SIGNATURE_LETTERS: usize = 88;

/// The bytes of a public key.
const KEY_BYTES: usize = 32;

/// The word of a request, which is signed and never sent, so a yes never passes for anything else.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Word {
    /// `PUT /yes`.
    Yes,
    /// `PUT /program`.
    Program,
}

impl Word {
    fn as_str(self) -> &'static str {
        match self {
            Self::Yes => "yes",
            Self::Program => "program",
        }
    }
}

/// The yes of the owner. It is good for this key and this meeting alone.
#[derive(Clone, Debug, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Yes {
    /// The machine the journal knows it as.
    pub machine: MachineId,
    /// The user the machine belongs to; only from protocol 2 on, and nothing else runs on a yes without one.
    #[serde(default)]
    pub owner: Option<OwnerId>,
    /// The line it first came with.
    pub meeting: MeetingId,
    /// The digest of the public key the machine shows.
    pub key: Digest,
    /// When the journal signed it.
    pub signed_at: Timestamp,
}

/// The program the journal wants on this machine. Its seal is checked on top of this.
#[derive(Clone, Debug, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct ProgramChoice {
    /// The machine it is for.
    pub machine: MachineId,
    /// The line that machine first came with.
    pub meeting: MeetingId,
    /// The version wanted.
    pub version: Version,
    /// The digest of its list.
    pub list: Digest,
    /// When the journal signed it.
    pub signed_at: Timestamp,
}

/// The public half of the order key, which the script of the line brought. No request can change it.
#[derive(Clone)]
pub struct OrderKey([u8; KEY_BYTES]);

impl OrderKey {
    /// Reads the key as the script holds it, in base64.
    pub fn from_base64(text: &str) -> Result<Self, Refusal> {
        let bytes = STANDARD.decode(text).map_err(|_| Refusal::Malformed)?;

        bytes.try_into().map(Self).map_err(|_| Refusal::Malformed)
    }

    /// Reads a yes, refused unless it is signed with this key and names this meeting and this key of the machine. A
    /// machine that holds a yes already names itself too.
    pub fn open_yes(
        &self,
        body: &[u8],
        meeting: &MeetingId,
        key: &Digest,
        machine: Option<&MachineId>,
    ) -> Result<Yes, Refusal> {
        let (yes, carried): (Yes, _) = self.open(Word::Yes, body)?;

        if !carried.is_empty() {
            Err(Refusal::Malformed)
        } else if machine.is_some_and(|known| *known != yes.machine) {
            Err(Refusal::OtherMachine)
        } else if yes.meeting != *meeting {
            Err(Refusal::OtherMeeting)
        } else if yes.key != *key {
            Err(Refusal::OtherKey)
        } else {
            Ok(yes)
        }
    }

    /// Reads the choice of a program and the bytes it carries, refused unless it is signed with this key and names this
    /// machine and this meeting.
    pub fn open_program<'a>(
        &self,
        body: &'a [u8],
        machine: &MachineId,
        meeting: &MeetingId,
    ) -> Result<(ProgramChoice, &'a [u8]), Refusal> {
        let (choice, carried): (ProgramChoice, _) = self.open(Word::Program, body)?;

        if choice.machine != *machine {
            Err(Refusal::OtherMachine)
        } else if choice.meeting != *meeting {
            Err(Refusal::OtherMeeting)
        } else {
            Ok((choice, carried))
        }
    }

    /// Reads a signed request: what it says, and the bytes it carries.
    fn open<'a, T: DeserializeOwned>(&self, word: Word, body: &'a [u8]) -> Result<(T, &'a [u8]), Refusal> {
        let (signature, rest) = line_of(body, SIGNATURE_LETTERS)?;
        let (text, carried) = line_of(rest, MOST_TEXT_BYTES)?;
        let signature = STANDARD.decode(signature).map_err(|_| Refusal::BadSignature)?;
        let signed = [word.as_str().as_bytes(), b"\n", text].concat();

        UnparsedPublicKey::new(&ED25519, &self.0).verify(&signed, &signature).map_err(|_| Refusal::BadSignature)?;

        let said = serde_json::from_slice(text).map_err(|_| Refusal::Malformed)?;

        Ok((said, carried))
    }
}

/// The first line without its end, and what follows it, refused when the line is longer than it may be.
fn line_of(bytes: &[u8], most: usize) -> Result<(&[u8], &[u8]), Refusal> {
    let end = bytes.iter().take(most.saturating_add(1)).position(|byte| *byte == b'\n');
    let Some(end) = end else {
        return Err(if bytes.len() > most { Refusal::TooLarge } else { Refusal::Malformed });
    };
    let (line, rest) = bytes.split_at_checked(end).ok_or(Refusal::Malformed)?;

    Ok((line, rest.split_first().ok_or(Refusal::Malformed)?.1))
}
