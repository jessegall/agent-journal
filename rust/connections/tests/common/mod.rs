//! A PHP that counts what it is asked, a machine that answers as it is told, and its side of the proof.

#![allow(dead_code, clippy::unwrap_used, clippy::expect_used, clippy::panic, clippy::indexing_slicing)]

use std::sync::atomic::{AtomicBool, AtomicUsize, Ordering};
use std::sync::{Arc, Mutex};

use aws_lc_rs::rand::SystemRandom;
use aws_lc_rs::signature::Ed25519KeyPair;
use base64::Engine as _;
use base64::engine::general_purpose::STANDARD;
use connections::{Answered, Away, Connections, Events, Hub, Journal, Link, Lost, Proven, Reply, Report, State};
use rustls::client::AlwaysResolvesClientRawPublicKeys;
use rustls::client::danger::{HandshakeSignatureValid, ServerCertVerified, ServerCertVerifier};
use rustls::crypto::{CryptoProvider, aws_lc_rs as provider_of, verify_tls13_signature_with_raw_key};
use rustls::pki_types::{CertificateDer, PrivatePkcs8KeyDer, ServerName, SubjectPublicKeyInfoDer, UnixTime};
use rustls::sign::CertifiedKey;
use rustls::{ClientConfig, DigitallySignedStruct, SignatureScheme};
use serde_json::{Value, json};
use tokio::io::{AsyncRead, AsyncReadExt as _, AsyncWrite, DuplexStream};
use tokio::sync::{mpsc, oneshot};
use tokio::task::JoinHandle;
use tokio_rustls::TlsConnector;
use wire::{Digest, Request};

pub const MACHINE: &str = "01mb0000000000000000000001";
pub const OTHER_MACHINE: &str = "01mb0000000000000000000002";
pub const MEETING: &str = "01mb0000000000000000000009";
pub const CODE: &str = "4k2m-9xq7";

/// A key of its own, as a program or a journal makes one.
#[derive(Clone)]
pub struct Key {
    certified: Arc<CertifiedKey>,
    pkcs8: Vec<u8>,
}

impl Key {
    pub fn new() -> Self {
        let pkcs8 = Ed25519KeyPair::generate_pkcs8(&SystemRandom::new()).unwrap().as_ref().to_vec();
        let signing = provider_of::sign::any_eddsa_type(&PrivatePkcs8KeyDer::from(pkcs8.clone())).unwrap();
        let public = signing.public_key().unwrap().to_vec();

        Self { certified: Arc::new(CertifiedKey::new(vec![CertificateDer::from(public)], signing)), pkcs8 }
    }

    /// The secret half as PHP gives the journal's key.
    pub fn pem(&self) -> String {
        format!("-----BEGIN PRIVATE KEY-----\n{}\n-----END PRIVATE KEY-----\n", STANDARD.encode(&self.pkcs8))
    }

    /// The secret half as `openssl_pkey_export` of PHP writes an Ed25519 key: without the public half beside it.
    pub fn exported_by_openssl() -> String {
        let mut der =
            vec![0x30, 0x2e, 0x02, 0x01, 0x00, 0x30, 0x05, 0x06, 0x03, 0x2b, 0x65, 0x70, 0x04, 0x22, 0x04, 0x20];

        der.resize(48, 0x07);

        format!("-----BEGIN PRIVATE KEY-----\n{}\n-----END PRIVATE KEY-----\n", STANDARD.encode(der))
    }

    pub fn digest(&self) -> Digest {
        Digest::of(self.certified.cert.first().unwrap())
    }
}

/// The state PHP tells: both doors open, these machines and, when asked, one line.
pub fn state(revision: u64, journal: &Key, machines: &[(&str, &Key)], has_line: bool) -> Value {
    let machines: Vec<Value> = machines
        .iter()
        .map(|(id, key)| json!({ "id": id, "key": key.digest().as_str(), "events_from": 5, "is_online": false }))
        .collect();
    let line = json!({ "meeting": MEETING, "code": Digest::of(CODE.as_bytes()).as_str(), "until": 4_000_000_000_u64 });

    json!({
        "revision": revision,
        "doors": { "front": "journal.example", "network": true },
        "machines": machines,
        "lines": if has_line { vec![line] } else { vec![] },
        "journal_key": journal.pem(),
    })
}

pub fn read(state: Value) -> State {
    serde_json::from_value(state).unwrap()
}

/// PHP: it counts what it is asked, and passes each report on to the test.
pub struct Php {
    pub asked: AtomicUsize,
    /// How often PHP was asked from a task that does not carry the application, as the real client refuses.
    pub outside: AtomicUsize,
    pub reports: mpsc::UnboundedSender<Value>,
    pub answer: Mutex<Result<Answered, Away>>,
    pub state: Mutex<Option<Value>>,
}

#[derive(Clone)]
pub struct StandIn(pub Arc<Php>);

tokio::task_local! {
    /// Set in every task the journal itself starts.
    static CARRIES_APPLICATION: ();
}

impl StandIn {
    fn note_asked(&self) {
        self.0.asked.fetch_add(1, Ordering::SeqCst);

        if CARRIES_APPLICATION.try_with(|()| ()).is_err() {
            self.0.outside.fetch_add(1, Ordering::SeqCst);
        }
    }
}

impl Journal for StandIn {
    fn spawn(&self, task: impl Future<Output = ()> + Send + 'static) -> tokio::task::AbortHandle {
        tokio::spawn(CARRIES_APPLICATION.scope((), task)).abort_handle()
    }

    async fn state(&self) -> Result<State, Away> {
        self.note_asked();
        self.0.state.lock().unwrap().clone().map(read).ok_or(Away)
    }

    async fn report(&self, report: &Report, revision: u64) -> Result<Answered, Away> {
        self.note_asked();
        let mut told = serde_json::to_value(report).unwrap();

        told["revision"] = revision.into();
        self.0.reports.send(told).unwrap();

        *self.0.answer.lock().unwrap()
    }
}

/// What a machine answers, and what it was asked.
pub struct Program {
    pub key: Key,
    pub first: AtomicUsize,
    pub number: AtomicUsize,
    pub code: Mutex<String>,
    pub is_silent: AtomicBool,
    /// Whether it never says who it is.
    pub is_mute: AtomicBool,
    pub asked: mpsc::UnboundedSender<String>,
    pub is_proven: AtomicBool,
    pub lines: Mutex<Option<mpsc::UnboundedReceiver<String>>>,
}

#[derive(Clone)]
pub struct Machine(pub Arc<Program>);

pub struct Lines(mpsc::UnboundedReceiver<String>);

impl Events for Lines {
    async fn next(&mut self) -> Result<Option<Vec<u8>>, Lost> {
        Ok(self.0.recv().await.map(String::into_bytes))
    }
}

/// The requests over one stream, which closes when they are dropped, as that of a real library does.
pub struct Served {
    machine: Machine,
    _stream: oneshot::Sender<()>,
}

impl Link for Served {
    type Events = Lines;

    async fn ask(&self, request: Request, _body: Vec<u8>, _most: usize) -> Result<Reply, Lost> {
        let body = match request {
            Request::Enroll => {
                self.machine.0.asked.send("enroll".to_owned()).unwrap();
                json!({ "protocol": 1, "code": *self.machine.0.code.lock().unwrap(), "name": "laptop",
                    "places": 1, "memory_bytes": 1, "disk_bytes": 1 })
            }
            Request::Hello { connection, .. } => {
                self.machine.0.number.store(connection.try_into().unwrap(), Ordering::SeqCst);
                self.machine.0.asked.send("hello".to_owned()).unwrap();

                if self.machine.0.is_mute.load(Ordering::SeqCst) {
                    std::future::pending::<()>().await;
                }

                json!({ "protocol": 1, "version": "1.0.0", "running_since": 1, "system": "linux-arm",
                    "docker": "on", "clock": 1, "highest_order": 0, "meeting": MEETING, "places": 1,
                    "memory_bytes": 1, "disk_bytes": 1, "update_refused": "",
                    "first": self.machine.0.first.load(Ordering::SeqCst) })
            }
            _ => {
                self.machine.0.asked.send("signed".to_owned()).unwrap();
                json!({})
            }
        };

        Ok(Reply { status: 200, body: body.to_string().into_bytes() })
    }

    async fn events(&self, from: u64) -> Result<Lines, Lost> {
        self.machine.0.asked.send(format!("events from {from}")).unwrap();
        self.machine.0.lines.lock().unwrap().take().map(Lines).ok_or(Lost)
    }

    async fn ping(&self) -> Result<(), Lost> {
        if self.machine.0.is_silent.load(Ordering::SeqCst) { std::future::pending().await } else { Ok(()) }
    }
}

/// One connection of a machine, as the test sees it.
pub struct Connected {
    pub machine: Machine,
    pub asked: mpsc::UnboundedReceiver<String>,
    pub events: mpsc::UnboundedSender<String>,
    pub serving: JoinHandle<()>,
    pub closed: JoinHandle<()>,
}

/// The service with its PHP.
pub struct Trial {
    pub hub: Arc<Hub>,
    pub journal: Key,
    pub service: Arc<Connections<StandIn>>,
    pub php: Arc<Php>,
    pub reports: mpsc::UnboundedReceiver<Value>,
}

impl Trial {
    /// A service that holds nothing yet.
    pub fn new() -> Self {
        let (sender, reports) = mpsc::unbounded_channel();
        let php = Arc::new(Php {
            asked: AtomicUsize::new(0),
            outside: AtomicUsize::new(0),
            reports: sender,
            answer: Mutex::new(Ok(Answered::Stored { revision: 1 })),
            state: Mutex::new(None),
        });
        let hub = Arc::new(Hub::default());

        Self { service: Connections::new(hub.clone(), StandIn(php.clone())), hub, journal: Key::new(), php, reports }
    }

    pub fn tell(&self, revision: u64, machines: &[(&str, &Key)], has_line: bool) {
        assert!(self.hub.take(read(state(revision, &self.journal, machines, has_line))));
    }

    /// How often PHP was asked.
    pub fn requests(&self) -> usize {
        self.php.asked.load(Ordering::SeqCst)
    }

    /// A connection that shows nothing yet: the far end of it, and the task that serves it.
    pub fn connect_raw(&self) -> (DuplexStream, JoinHandle<()>) {
        let (arrival, pass) = self.service.admit(&["network"], "journal.local", &[]).expect("the door");
        let (near, far) = tokio::io::duplex(64 * 1024);
        let service = self.service.clone();
        let speak = |_| async { None::<Served> };

        (near, tokio::spawn(service.meet(far, arrival, pass, speak)))
    }

    /// A connection through the door of the own network with this key.
    pub fn connect(&self, key: &Key) -> Connected {
        self.connect_as(key, 0)
    }

    /// The same, saying in `/hello` which first connection it belongs to.
    pub fn connect_as(&self, key: &Key, first: usize) -> Connected {
        let (arrival, pass) = self.service.admit(&["network"], "journal.local", &["192.168.1.9"]).expect("the door");
        let (asked_sender, asked) = mpsc::unbounded_channel();
        let (events, lines) = mpsc::unbounded_channel();
        let machine = Machine(Arc::new(Program {
            key: key.clone(),
            first: AtomicUsize::new(first),
            number: AtomicUsize::new(0),
            code: Mutex::new(CODE.to_owned()),
            is_silent: AtomicBool::new(false),
            is_mute: AtomicBool::new(false),
            asked: asked_sender,
            is_proven: AtomicBool::new(false),
            lines: Mutex::new(Some(lines)),
        }));
        let (near, far) = tokio::io::duplex(64 * 1024);
        let answering = machine.clone();
        let service = self.service.clone();
        let serving = tokio::spawn(service.meet(far, arrival, pass, move |proven| async move {
            answering.0.is_proven.store(true, Ordering::SeqCst);

            let (stream, dropped) = oneshot::channel();

            tokio::spawn(hold(proven, dropped));

            Some(Served { machine: answering, _stream: stream })
        }));
        let closed = tokio::spawn(program_side(near, key.clone(), self.journal.digest()));

        Connected { machine, asked, events, serving, closed }
    }
}

async fn hold(mut proven: Proven<DuplexStream>, dropped: oneshot::Receiver<()>) {
    let mut rest = Vec::new();

    tokio::select! {
        _ = proven.stream.read_to_end(&mut rest) => {}
        _ = dropped => {}
    }
}

/// The side of the program: the proof with its key, against the journal's key alone.
pub async fn program_side(carrier: DuplexStream, key: Key, journal: Digest) {
    if let Ok(mut stream) = proof_over(carrier, key, journal).await {
        let mut rest = Vec::new();

        stream.read_to_end(&mut rest).await.ok();
    }
}

pub async fn proof_over<S: AsyncRead + AsyncWrite + Unpin>(
    carrier: S,
    key: Key,
    journal: Digest,
) -> std::io::Result<tokio_rustls::client::TlsStream<S>> {
    let provider = Arc::new(provider_of::default_provider());
    let config = ClientConfig::builder_with_provider(provider.clone())
        .with_protocol_versions(&[&rustls::version::TLS13])
        .unwrap()
        .dangerous()
        .with_custom_certificate_verifier(Arc::new(Pinned { journal, provider }))
        .with_client_cert_resolver(Arc::new(AlwaysResolvesClientRawPublicKeys::new(key.certified)));
    let name = ServerName::try_from("journal").unwrap();

    TlsConnector::from(Arc::new(config)).connect(name, carrier).await
}

#[derive(Debug)]
struct Pinned {
    journal: Digest,
    provider: Arc<CryptoProvider>,
}

impl ServerCertVerifier for Pinned {
    fn verify_server_cert(
        &self,
        key: &CertificateDer<'_>,
        _: &[CertificateDer<'_>],
        _: &ServerName<'_>,
        _: &[u8],
        _: UnixTime,
    ) -> Result<ServerCertVerified, rustls::Error> {
        if Digest::of(key) == self.journal {
            Ok(ServerCertVerified::assertion())
        } else {
            Err(rustls::Error::General("another journal".to_owned()))
        }
    }

    fn verify_tls12_signature(
        &self,
        _: &[u8],
        _: &CertificateDer<'_>,
        _: &DigitallySignedStruct,
    ) -> Result<HandshakeSignatureValid, rustls::Error> {
        Err(rustls::Error::General("no".to_owned()))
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

/// Shows this public key and signs with another secret half; gives what the other side said.
pub async fn with_another_secret(mut carrier: DuplexStream, shown: &Key, secret: &Key, journal: Digest) -> String {
    let signing = provider_of::sign::any_eddsa_type(&PrivatePkcs8KeyDer::from(secret.pkcs8.clone())).unwrap();
    let mixed = Arc::new(CertifiedKey::new(shown.certified.cert.clone(), signing));
    let provider = Arc::new(provider_of::default_provider());
    let config = ClientConfig::builder_with_provider(provider.clone())
        .with_protocol_versions(&[&rustls::version::TLS13])
        .unwrap()
        .dangerous()
        .with_custom_certificate_verifier(Arc::new(Pinned { journal, provider }))
        .with_client_cert_resolver(Arc::new(AlwaysResolvesClientRawPublicKeys::new(mixed)));
    let name = ServerName::try_from("journal").unwrap();

    match TlsConnector::from(Arc::new(config)).connect(name, &mut carrier).await {
        Ok(mut stream) => match stream.read_to_end(&mut Vec::new()).await {
            Ok(_) => "closed without a word".to_owned(),
            Err(error) => error.to_string(),
        },
        Err(error) => format!("handshake: {error}"),
    }
}
