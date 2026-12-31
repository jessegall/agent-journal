//! What the service asks PHP.

use std::future::Future;
use std::time::Duration;

use laravel::http::client;
use serde::{Deserialize, Serialize};
use tokio::task::AbortHandle;

use crate::{Report, Secrets, State};

/// How long PHP may take to answer.
const PATIENCE: Duration = Duration::from_secs(30);

/// PHP did not answer, or not as it should.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub struct Away;

/// What PHP answered to a report.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Answered {
    /// It is stored, and PHP is at this revision.
    Stored {
        /// The revision of the state of PHP.
        revision: u64,
    },
    /// PHP does not know the machine.
    UnknownMachine,
    /// The line already has another key.
    LineTaken,
    /// It does not take what was told, however often.
    Refused,
}

/// PHP, as the service asks it.
pub trait Journal: Send + Sync + 'static {
    /// The whole state, with the journal's key.
    fn state(&self) -> impl Future<Output = Result<State, Away>> + Send;

    /// Tells what happened, with the revision this service holds.
    fn report(&self, report: &Report, revision: u64) -> impl Future<Output = Result<Answered, Away>> + Send;

    /// Starts a task from which this journal can be asked.
    fn spawn(&self, task: impl Future<Output = ()> + Send + 'static) -> AbortHandle {
        tokio::spawn(task).abort_handle()
    }
}

/// PHP over the port of the front door that is for this service alone.
#[derive(Clone)]
pub struct HttpJournal {
    address: String,
    secrets: Secrets,
}

#[derive(Serialize)]
struct Told<'a> {
    revision: u64,
    #[serde(flatten)]
    report: &'a Report,
}

#[derive(Deserialize)]
struct Revision {
    revision: u64,
}

impl HttpJournal {
    /// PHP at this address.
    pub fn new(address: impl Into<String>, secrets: Secrets) -> Self {
        Self { address: address.into(), secrets }
    }

    /// Sends the request with the secret, and once more with what the file holds then when PHP refuses it: the app
    /// writes a new one at its start.
    async fn send(&self, path: &str, body: Option<&[u8]>) -> Result<(u16, String), Away> {
        let mut tries = 0;

        loop {
            let secret = self.secrets.for_php().await.ok_or(Away)?;
            let address = format!("{}/machines/service/{path}", self.address);
            let request = match body {
                Some(body) => client::post(address).body(body.to_vec(), "application/json"),
                None => client::get(address),
            };
            let answered = request.token(secret).timeout(PATIENCE).await.map_err(|_| Away)?;
            let status = answered.status().as_u16();

            tries += 1;

            if status != 401 || tries > 1 {
                return Ok((status, answered.text().into_owned()));
            }
        }
    }
}

impl Journal for HttpJournal {
    fn spawn(&self, task: impl Future<Output = ()> + Send + 'static) -> AbortHandle {
        // Laravel's client works only in a task that carries the application.
        laravel::task::spawn(task).abort_handle()
    }

    async fn state(&self) -> Result<State, Away> {
        match self.send("state", None).await? {
            (200, text) => serde_json::from_str(&text).map_err(|_| Away),
            _ => Err(Away),
        }
    }

    async fn report(&self, report: &Report, revision: u64) -> Result<Answered, Away> {
        let body = serde_json::to_vec(&Told { revision, report }).map_err(|_| Away)?;

        match self.send("reports", Some(&body)).await? {
            (200, text) => {
                serde_json::from_str(&text).map(|Revision { revision }| Answered::Stored { revision }).map_err(|_| Away)
            }
            (404, _) => Ok(Answered::UnknownMachine),
            (409, _) => Ok(Answered::LineTaken),
            (422, _) => Ok(Answered::Refused),
            _ => Err(Away),
        }
    }
}
