//! Digests as PHP writes them.

use sha2::{Digest, Sha256};

/// The SHA-256 of the bytes, in hexadecimal letters.
pub fn hash_of(bytes: &[u8]) -> String {
    Sha256::digest(bytes).iter().map(|byte| format!("{byte:02x}")).collect()
}
