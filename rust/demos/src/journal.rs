//! What the proxy asks the journal: whether a ticket opens a demo, whether a grant still holds, and that it was used.

use std::future::Future;
use std::time::Duration;

use bytes::Bytes;
use http_body_util::{BodyExt, Full, Limited};
use hyper::client::conn::http1;
use hyper::{Request, StatusCode};
use hyper_util::rt::TokioIo;
use serde::{Deserialize, Serialize};
use tokio::net::TcpStream;
use tokio::time::timeout;

/// How long the journal may take to answer.
const PATIENCE: Duration = Duration::from_secs(10);

/// The most bytes an answer of the journal holds.
const LONGEST_ANSWER: usize = 16 * 1024;

/// The journal did not answer, or not as it should.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub struct Away;

/// A ticket as it arrives at a demo's address.
#[derive(Debug, Serialize)]
pub struct Arrival<'a> {
    /// The ticket of the form.
    pub ticket: &'a str,
    /// The demo's address, such as `http://shop-k3f9.localhost:54720`.
    pub host: &'a str,
    /// The address of the page that sent it.
    pub origin: &'a str,
}

/// What a grant of a demo's address allows now.
#[derive(Clone, Debug, Default, Deserialize, Eq, PartialEq)]
pub struct Standing {
    /// The page of the journal that opens the demo; none when the address is no demo's.
    pub launch: Option<String>,
    /// The names of the journal's own cookies; a browser that sends one to a demo's address does not keep them apart.
    #[serde(default)]
    pub cookies: Vec<String>,
    /// The socket of the running app; none when the grant does not hold or the app does not run.
    pub socket: Option<String>,
    /// The demo and its run, when the grant holds.
    pub demo: Option<String>,
    /// The number of that run.
    pub run: Option<u64>,
}

/// The journal, as the proxy asks it.
pub trait Journal: Send + Sync + 'static {
    /// The grant the ticket gives, none when it is used, expired or made for another address or page.
    fn open(&self, arrival: &Arrival<'_>) -> impl Future<Output = Result<Option<String>, Away>> + Send;

    /// What the grant allows at the address, also without a grant.
    fn standing(&self, host: &str, grant: Option<&str>) -> impl Future<Output = Result<Standing, Away>> + Send;

    /// Keeps the run awake.
    fn used(&self, demo: &str, run: u64) -> impl Future<Output = Result<(), Away>> + Send;
}

/// The journal over the port of the front door that is for this proxy alone.
#[derive(Clone, Debug)]
pub struct HttpJournal {
    address: String,
}

#[derive(Serialize)]
struct Asked<'a> {
    host: &'a str,
    grant: Option<&'a str>,
}

#[derive(Serialize)]
struct Used<'a> {
    demo: &'a str,
    run: u64,
}

#[derive(Deserialize)]
struct Granted {
    grant: String,
}

impl HttpJournal {
    /// The journal at this host and port.
    pub fn new(address: impl Into<String>) -> Self {
        Self { address: address.into() }
    }

    async fn post(&self, path: &str, body: &impl Serialize) -> Result<(StatusCode, Bytes), Away> {
        let body = serde_json::to_vec(body).map_err(|_| Away)?;
        let answered = async {
            let stream = TcpStream::connect(&self.address).await.map_err(|_| Away)?;
            let (mut sender, connection) = http1::handshake(TokioIo::new(stream)).await.map_err(|_| Away)?;

            tokio::spawn(connection);

            let request = Request::post(format!("/demo-door/{path}"))
                .header("host", &self.address)
                .header("content-type", "application/json")
                .header("accept", "application/json")
                .body(Full::new(Bytes::from(body)))
                .map_err(|_| Away)?;
            let response = sender.send_request(request).await.map_err(|_| Away)?;
            let status = response.status();
            let answer = Limited::new(response.into_body(), LONGEST_ANSWER).collect().await.map_err(|_| Away)?;

            Ok((status, answer.to_bytes()))
        };

        timeout(PATIENCE, answered).await.map_err(|_| Away)?
    }
}

impl Journal for HttpJournal {
    async fn open(&self, arrival: &Arrival<'_>) -> Result<Option<String>, Away> {
        match self.post("open", arrival).await? {
            (StatusCode::OK, answer) => {
                serde_json::from_slice::<Granted>(&answer).map(|granted| Some(granted.grant)).map_err(|_| Away)
            }
            (StatusCode::NOT_FOUND, _) => Ok(None),
            _ => Err(Away),
        }
    }

    async fn standing(&self, host: &str, grant: Option<&str>) -> Result<Standing, Away> {
        match self.post("check", &Asked { host, grant }).await? {
            (StatusCode::OK, answer) => serde_json::from_slice(&answer).map_err(|_| Away),
            _ => Err(Away),
        }
    }

    async fn used(&self, demo: &str, run: u64) -> Result<(), Away> {
        match self.post("used", &Used { demo, run }).await? {
            (status, _) if status.is_success() => Ok(()),
            _ => Err(Away),
        }
    }
}
