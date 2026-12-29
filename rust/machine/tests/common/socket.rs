//! Real TLS front door and report receiver for machine socket tests.

#![allow(clippy::unwrap_used)]

use std::path::Path;
use std::process::Command;
use std::sync::Arc;
use std::time::Duration;

use aws_lc_rs::digest::{SHA256, digest};
use aws_lc_rs::rand::SystemRandom;
use aws_lc_rs::signature::Ed25519KeyPair;
use base64::Engine as _;
use base64::engine::general_purpose::STANDARD;
use connections::{Answered, Away, Journal as ServiceJournal, Report, State};
use journal_socket::Carrier;
use journal_socket::tungstenite::client::IntoClientRequest;
use journal_socket::tungstenite::handshake::server::Request;
use rustls::ServerConfig;
use rustls::crypto::aws_lc_rs as provider_of;
use rustls::pki_types::pem::PemObject;
use rustls::pki_types::{CertificateDer, PrivateKeyDer, PrivatePkcs8KeyDer};
use rustls::server::ParsedCertificate;
use serde_json::Value;
use tokio::io::copy_bidirectional;
use tokio::net::{TcpListener, TcpStream};
use tokio::sync::mpsc;
use tokio::time::timeout;
use tokio_rustls::TlsAcceptor;
use wire::Digest;

pub struct Reports(pub mpsc::UnboundedSender<Value>);

impl ServiceJournal for Reports {
    async fn state(&self) -> Result<State, Away> {
        Err(Away)
    }

    async fn report(&self, report: &Report, revision: u64) -> Result<Answered, Away> {
        self.0.send(serde_json::to_value(report).unwrap()).map_err(|_| Away)?;

        Ok(Answered::Stored { revision })
    }
}

pub fn front_key(path: &Path) -> (TlsAcceptor, String) {
    std::fs::create_dir_all(path).unwrap();
    let cert = path.join("cert.pem");
    let key = path.join("key.pem");
    let status = Command::new("openssl")
        .args(["req", "-x509", "-newkey", "ed25519", "-nodes", "-subj", "/CN=machine-trial"])
        .arg("-keyout")
        .arg(&key)
        .arg("-out")
        .arg(&cert)
        .output()
        .unwrap();
    assert!(status.status.success(), "{}", String::from_utf8_lossy(&status.stderr));

    let cert = CertificateDer::from_pem_file(cert).unwrap();
    let key = PrivateKeyDer::from_pem_file(key).unwrap();
    let public = ParsedCertificate::try_from(&cert).unwrap().subject_public_key_info();
    let pin = format!("sha256//{}", STANDARD.encode(digest(&SHA256, public.as_ref()).as_ref()));
    let config = ServerConfig::builder_with_provider(Arc::new(provider_of::default_provider()))
        .with_safe_default_protocol_versions()
        .unwrap()
        .with_no_client_auth()
        .with_single_cert(vec![cert], key)
        .unwrap();

    (TlsAcceptor::from(Arc::new(config)), pin)
}

pub fn journal_key() -> (String, Digest) {
    let secret = Ed25519KeyPair::generate_pkcs8(&SystemRandom::new()).unwrap();
    let private = PrivatePkcs8KeyDer::from(secret.as_ref());
    let signing = provider_of::sign::any_eddsa_type(&private).unwrap();
    let digest = Digest::of(signing.public_key().unwrap().as_ref());
    let pem = format!("-----BEGIN PRIVATE KEY-----\n{}\n-----END PRIVATE KEY-----\n", STANDARD.encode(secret.as_ref()));

    (pem, digest)
}

pub async fn proxy(listener: TcpListener, tls: TlsAcceptor, destination: std::net::SocketAddr) {
    while let Ok((socket, _)) = listener.accept().await {
        let tls = tls.clone();

        tokio::spawn(async move {
            let Ok(stream) = tls.accept(socket).await else { return };
            let Ok(mut front) = Carrier::accept(stream, |_: &Request, answer| Ok(answer)).await else { return };
            let socket = TcpStream::connect(destination).await.unwrap();
            let mut request = format!("ws://{destination}/connect").into_client_request().unwrap();
            request.headers_mut().insert("journal-door", "network".parse().unwrap());
            let mut service = Carrier::dial(socket, request).await.unwrap();

            copy_bidirectional(&mut front, &mut service).await.ok();
        });
    }
}

pub async fn next_report(reports: &mut mpsc::UnboundedReceiver<Value>, kind: &str) -> Value {
    timeout(Duration::from_secs(8), async {
        while let Some(report) = reports.recv().await {
            if report.get("type").and_then(Value::as_str) == Some(kind) {
                return Some(report);
            }
        }

        None
    })
    .await
    .unwrap()
    .unwrap()
}
