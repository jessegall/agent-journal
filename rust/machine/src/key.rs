//! The key of the machine: made here, kept in a file only its user reads, and never shown.

use std::sync::Arc;

use aws_lc_rs::rand::SystemRandom;
use aws_lc_rs::signature::Ed25519KeyPair;
use rustls::crypto::aws_lc_rs::sign::any_eddsa_type;
use rustls::pki_types::{CertificateDer, PrivatePkcs8KeyDer};
use rustls::sign::CertifiedKey;
use wire::Digest;

use crate::{Folder, Unsafe};

/// The file that holds the secret half.
pub(crate) const FILE: &str = "key";

/// The key as the handshake uses it, and its secret half to keep.
#[derive(Clone)]
pub struct MachineKey {
    certified: Arc<CertifiedKey>,
    pkcs8: Vec<u8>,
}

impl MachineKey {
    /// A new key; none when the system gives no randomness.
    pub fn make() -> Option<Self> {
        let pkcs8 = Ed25519KeyPair::generate_pkcs8(&SystemRandom::new()).ok()?;

        Self::of(pkcs8.as_ref().to_vec())
    }

    /// The key of the folder; none when it holds none.
    pub fn read(folder: &Folder) -> Result<Option<Self>, Unsafe> {
        let Some(pkcs8) = folder.read(FILE)? else { return Ok(None) };

        Self::of(pkcs8).map(Some).ok_or_else(|| Unsafe::Broken(folder.file(FILE)))
    }

    /// The secret half as it is kept.
    pub(crate) fn secret(&self) -> Vec<u8> {
        self.pkcs8.clone()
    }

    /// The digest of the public key as it stands in the handshake (SPKI).
    pub fn digest(&self) -> Digest {
        Digest::of(self.certified.cert.first().map_or(&[][..], |key| key.as_ref()))
    }

    pub(crate) fn certified(&self) -> Arc<CertifiedKey> {
        self.certified.clone()
    }

    fn of(pkcs8: Vec<u8>) -> Option<Self> {
        let signing = any_eddsa_type(&PrivatePkcs8KeyDer::from(pkcs8.clone())).ok()?;
        let public = signing.public_key()?.to_vec();
        let certified = Arc::new(CertifiedKey::new(vec![CertificateDer::from(public)], signing));

        Some(Self { certified, pkcs8 })
    }
}
