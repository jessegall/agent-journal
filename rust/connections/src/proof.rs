//! The proof: TLS 1.3 inside the carrier, in which each side shows its bare public key (RFC 7250) and shows that it
//! holds the secret half. Only the key counts. No session is resumed and nothing is read early.

use std::io;
use std::pin::Pin;
use std::sync::Arc;
use std::task::{Context, Poll};
use std::time::Duration;

use rustls::client::danger::HandshakeSignatureValid;
use rustls::crypto::{CryptoProvider, aws_lc_rs, verify_tls13_signature_with_raw_key};
use rustls::pki_types::pem::PemObject;
use rustls::pki_types::{CertificateDer, PrivateKeyDer, SubjectPublicKeyInfoDer, UnixTime};
use rustls::server::danger::{ClientCertVerified, ClientCertVerifier};
use rustls::server::{AlwaysResolvesServerRawPublicKeys, NoServerSessionStorage};
use rustls::sign::CertifiedKey;
use rustls::{DigitallySignedStruct, DistinguishedName, PeerIncompatible, ServerConfig, SignatureScheme};
use tokio::io::{AsyncRead, AsyncWrite, ReadBuf};
use tokio_rustls::TlsAcceptor;
use tokio_rustls::server::TlsStream;
use wire::Digest;

use crate::Hub;

/// The most bytes read from a connection before its proof.
const MOST_UNPROVEN_BYTES: usize = 16 * 1024;

/// How long a connection has for its proof and for what opens the requests inside it.
pub(crate) const PATIENCE: Duration = Duration::from_secs(5);

/// A stream that gives only so many bytes until the limit is lifted.
pub struct Bounded<S> {
    stream: S,
    left: Option<usize>,
}

impl<S: AsyncRead + Unpin> AsyncRead for Bounded<S> {
    fn poll_read(
        mut self: Pin<&mut Self>,
        context: &mut Context<'_>,
        buffer: &mut ReadBuf<'_>,
    ) -> Poll<io::Result<()>> {
        let before = buffer.filled().len();
        let read = Pin::new(&mut self.stream).poll_read(context, buffer);
        let taken = buffer.filled().len() - before;

        if let Some(left) = self.left {
            let Some(left) = left.checked_sub(taken) else {
                return Poll::Ready(Err(io::Error::from(io::ErrorKind::InvalidData)));
            };

            self.left = Some(left);
        }

        read
    }
}

impl<S: AsyncWrite + Unpin> AsyncWrite for Bounded<S> {
    fn poll_write(mut self: Pin<&mut Self>, context: &mut Context<'_>, bytes: &[u8]) -> Poll<io::Result<usize>> {
        Pin::new(&mut self.stream).poll_write(context, bytes)
    }

    fn poll_flush(mut self: Pin<&mut Self>, context: &mut Context<'_>) -> Poll<io::Result<()>> {
        Pin::new(&mut self.stream).poll_flush(context)
    }

    fn poll_shutdown(mut self: Pin<&mut Self>, context: &mut Context<'_>) -> Poll<io::Result<()>> {
        Pin::new(&mut self.stream).poll_shutdown(context)
    }
}

/// A connection that proved its key.
pub struct Proven<S> {
    /// The stream inside the proof.
    pub stream: TlsStream<Bounded<S>>,
    /// The digest of the key the other side holds.
    pub key: Digest,
}

/// The journal's key as the handshake uses it.
pub(crate) fn journal_key(pem: &str) -> Option<Arc<CertifiedKey>> {
    let secret = PrivateKeyDer::from_pem_slice(pem.as_bytes()).ok()?;
    let signing = aws_lc_rs::sign::any_eddsa_type(match &secret {
        PrivateKeyDer::Pkcs8(secret) => secret,
        _ => return None,
    })
    .ok()?;
    let public = signing.public_key()?;

    Some(Arc::new(CertifiedKey::new(vec![CertificateDer::from(public.to_vec())], signing)))
}

/// Takes the proof of a connection. Every way it fails looks the same to the other side and here.
pub(crate) async fn prove<S>(hub: Arc<Hub>, carrier: S) -> Option<Proven<S>>
where
    S: AsyncRead + AsyncWrite + Unpin,
{
    let config = config_of(&hub)?;
    let bounded = Bounded { stream: carrier, left: Some(MOST_UNPROVEN_BYTES) };
    let mut stream = tokio::time::timeout(PATIENCE, TlsAcceptor::from(config).accept(bounded)).await.ok()?.ok()?;

    stream.get_mut().0.left = None;

    let key = Digest::of(stream.get_ref().1.peer_certificates()?.first()?);

    // Looked up only now that its holder signed with it, so an unknown key and a wrong signature end alike.
    hub.may_meet(&key).then_some(Proven { stream, key })
}

fn config_of(hub: &Hub) -> Option<Arc<ServerConfig>> {
    let journal = hub.journal_key()?;
    let provider = Arc::new(aws_lc_rs::default_provider());
    let any = Arc::new(AnyKey { provider: provider.clone() });
    let mut config = ServerConfig::builder_with_provider(provider)
        .with_protocol_versions(&[&rustls::version::TLS13])
        .ok()?
        .with_client_cert_verifier(any)
        .with_cert_resolver(Arc::new(AlwaysResolvesServerRawPublicKeys::new(journal)));

    config.session_storage = Arc::new(NoServerSessionStorage {});
    config.send_tls13_tickets = 0;

    Some(Arc::new(config))
}

/// Takes any raw key whose holder signs with it; [`prove`] then looks the key up.
struct AnyKey {
    provider: Arc<CryptoProvider>,
}

impl std::fmt::Debug for AnyKey {
    fn fmt(&self, formatter: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        formatter.write_str("AnyKey")
    }
}

impl ClientCertVerifier for AnyKey {
    fn root_hint_subjects(&self) -> &[DistinguishedName] {
        &[]
    }

    fn verify_client_cert(
        &self,
        _key: &CertificateDer<'_>,
        _intermediates: &[CertificateDer<'_>],
        _now: UnixTime,
    ) -> Result<ClientCertVerified, rustls::Error> {
        Ok(ClientCertVerified::assertion())
    }

    fn verify_tls12_signature(
        &self,
        _message: &[u8],
        _key: &CertificateDer<'_>,
        _signature: &DigitallySignedStruct,
    ) -> Result<HandshakeSignatureValid, rustls::Error> {
        Err(rustls::Error::PeerIncompatible(PeerIncompatible::Tls12NotOffered))
    }

    fn verify_tls13_signature(
        &self,
        message: &[u8],
        key: &CertificateDer<'_>,
        signature: &DigitallySignedStruct,
    ) -> Result<HandshakeSignatureValid, rustls::Error> {
        verify_tls13_signature_with_raw_key(
            message,
            &SubjectPublicKeyInfoDer::from(key.as_ref()),
            signature,
            &self.provider.signature_verification_algorithms,
        )
    }

    fn supported_verify_schemes(&self) -> Vec<SignatureScheme> {
        vec![SignatureScheme::ED25519]
    }

    fn requires_raw_public_keys(&self) -> bool {
        true
    }
}
