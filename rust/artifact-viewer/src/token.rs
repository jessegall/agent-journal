//! Secrets of thirty-two random bytes and their digests.

use base64::{Engine, engine::general_purpose::URL_SAFE_NO_PAD};
use sha2::{Digest, Sha256};
use std::io;

/// How many characters a secret or a ticket has.
pub const TOKEN_LENGTH: usize = 43;

/// A new secret.
pub fn random() -> io::Result<String> {
    let mut bytes = [0; 32];
    getrandom::fill(&mut bytes).map_err(|_| io::Error::other("randomness unavailable"))?;
    Ok(URL_SAFE_NO_PAD.encode(bytes))
}

/// Whether the text is written as a secret is.
pub fn valid_token(token: &str) -> bool {
    token.len() == TOKEN_LENGTH && URL_SAFE_NO_PAD.decode(token).is_ok_and(|bytes| bytes.len() == 32)
}

/// The SHA-256 of the bytes, in hexadecimal.
pub fn digest(bytes: &[u8]) -> String {
    Sha256::digest(bytes).iter().map(|byte| format!("{byte:02x}")).collect()
}
