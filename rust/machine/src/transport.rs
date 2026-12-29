//! The way to the journal, which libraries have to give: a WebSocket, the proof inside it and HTTP/2 inside that.
//! This is all the rest of the program knows of it.

use std::future::Future;
use std::sync::Arc;
use std::time::Duration;

use http::Uri;
use journal_socket::Carrier;
use journal_socket::tungstenite::client::IntoClientRequest;
use rustls::ClientConfig;
use rustls::pki_types::ServerName;
use tokio::net::TcpStream;
use tokio::sync::{oneshot, watch};
use tokio::time::timeout;
use tokio_rustls::TlsConnector;
use wire::Request;

use crate::{HttpCalls, Journal, MachineKey, outer_tls, prove};

const PATIENCE: Duration = Duration::from_secs(15);

/// The journal was not reached, or did not prove to be the journal.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub struct Unreachable;

/// What the machine answers.
#[derive(Debug)]
pub enum Answer {
    /// A status and a body, which is all.
    Whole {
        /// The status.
        status: u16,
        /// The body.
        body: Vec<u8>,
    },
    /// Status 200 and lines that keep coming: the value now, and each one that takes its place.
    Lines(watch::Receiver<Vec<u8>>),
}

impl Answer {
    /// A status without a body, which says nothing more.
    pub(crate) fn empty(status: u16) -> Self {
        Self::Whole { status, body: Vec::new() }
    }
}

/// One request of the journal.
pub struct Call {
    /// Its method.
    pub method: String,
    /// Its path with query.
    pub target: String,
    /// Its body, of which no more than [`most_body_bytes`] is read.
    pub body: Vec<u8>,
    /// Takes the answer.
    pub reply: oneshot::Sender<Answer>,
}

/// The most bytes read of the body of a request; 0 for one that does not exist.
pub fn most_body_bytes(method: &str, target: &str) -> usize {
    Request::of(method, target).map_or(0, Request::most_body_bytes)
}

/// The requests that come over one proven connection.
pub trait Calls: Send {
    /// The next one; none once the connection is closed.
    fn next(&mut self) -> impl Future<Output = Option<Call>> + Send;

    /// Stops accepting requests and closes the connection.
    fn close(&mut self) -> impl Future<Output = ()> + Send {
        std::future::ready(())
    }
}

/// Opens the way to the journal.
pub trait Transport: Send {
    /// What comes over a connection.
    type Calls: Calls;

    /// Connects to `/connect`, proves both sides, and serves HTTP/2 inside.
    fn open(&mut self) -> impl Future<Output = Result<Self::Calls, Unreachable>> + Send;
}

/// Opens a pinned or publicly trusted front door and proves the journal's inner key.
pub struct SocketTransport {
    address: String,
    tls: Option<Arc<ClientConfig>>,
    journal: wire::Digest,
    key: MachineKey,
}

impl SocketTransport {
    /// Prepares the way to the journal of this meeting or an earlier approval.
    pub fn new(journal: &Journal, key: MachineKey) -> Self {
        let tls = outer_tls::config(journal.pin.as_deref()).map(Arc::new);

        Self { address: journal.address.clone(), tls, journal: journal.journal_key.clone(), key }
    }

    async fn connect(&self) -> Option<HttpCalls> {
        let address: Uri = self.address.parse().ok()?;
        let target = address.path_and_query()?.as_str();

        if address.scheme_str() != Some("wss") || target != "/connect" {
            return None;
        }

        let host = address.host()?;
        let host = host.strip_prefix('[').and_then(|host| host.strip_suffix(']')).unwrap_or(host);
        let name = ServerName::try_from(host.to_owned()).ok()?;
        let tls = TlsConnector::from(self.tls.clone()?);
        let socket = TcpStream::connect((host, address.port_u16().unwrap_or(443))).await.ok()?;
        let stream = tls.connect(name, socket).await.ok()?;
        let request = self.address.as_str().into_client_request().ok()?;
        let carrier = Carrier::dial(stream, request).await.ok()?;
        let proven = prove(carrier, &self.key, &self.journal).await.ok()?;

        HttpCalls::open(proven).await
    }
}

impl Transport for SocketTransport {
    type Calls = HttpCalls;

    async fn open(&mut self) -> Result<HttpCalls, Unreachable> {
        timeout(PATIENCE, self.connect()).await.ok().flatten().ok_or(Unreachable)
    }
}
