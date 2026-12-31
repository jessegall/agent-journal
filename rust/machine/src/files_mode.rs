//! `journal-machine files`: answers questions about the files of one folder, and does nothing else. It holds no key of a
//! machine, takes no order and starts no program.

use std::io;
use std::path::Path;
use std::sync::Arc;
use std::time::Duration;

use files::{ANSWER_LIMIT, Project, QUESTION_BYTES_MOST, answer};
use http::Uri;
use journal_socket::tungstenite::client::IntoClientRequest;
use journal_socket::{Carrier, read_frame, write_frame};
use rustls::pki_types::ServerName;
use tokio::io::{AsyncRead, AsyncWrite};
use tokio::net::TcpStream;
use tokio::time::timeout;
use tokio_rustls::TlsConnector;

use crate::outer_tls;

/// The path of the journal this mode connects to.
const PATH: &str = "/folder-files";

/// How long the journal has to let the program in.
const PATIENCE: Duration = Duration::from_secs(15);

/// After how long without a question the program ends.
pub const QUIET: Duration = Duration::from_secs(15 * 60);

/// The one folder and the journal that may ask about it.
pub struct FolderFiles<'a> {
    /// The address of the journal, such as `http://localhost:54700`.
    pub journal: &'a str,
    /// The folder that is linked to a project.
    pub folder: &'a Path,
    /// The key this start was given, which opens the door once.
    pub key: &'a str,
    /// The pin of the certificate of the journal, when it has one of its own.
    pub pin: Option<&'a str>,
    /// The names that are private beside those that always are.
    pub private_names: Vec<String>,
}

impl FolderFiles<'_> {
    /// Connects, and answers until nobody asked for so long, the journal closed the connection or the disk is stuck.
    pub async fn serve(self, quiet: Duration) -> io::Result<()> {
        let folder = self.folder.to_owned();
        let project = files::within(ANSWER_LIMIT, move || Project::open(&folder, self.private_names))?
            .map(Arc::new)
            .map_err(|refusal| io::Error::other(format!("the folder cannot be read: {refusal:?}")))?;
        let address: Uri = self.journal.parse().map_err(|_| invalid("the address of the journal"))?;
        let host = address.host().ok_or_else(|| invalid("the host of the journal"))?;
        let host = host.strip_prefix('[').and_then(|host| host.strip_suffix(']')).unwrap_or(host);
        // The journal on this machine listens at the first address of it.
        let reached = if host == "localhost" { "127.0.0.1" } else { host };
        let authority = address.authority().ok_or_else(|| invalid("the host of the journal"))?;

        match address.scheme_str() {
            // Without encryption the key would be read on the way, so only a journal on this machine is reached like that.
            Some("http") if ["127.0.0.1", "::1"].contains(&reached) => {
                let stream = within(TcpStream::connect((reached, address.port_u16().unwrap_or(80)))).await?;

                answered(within(dial(stream, &format!("ws://{authority}{PATH}"), self.key)).await?, &project, quiet)
                    .await
            }
            Some("https") => {
                let tls = outer_tls::config(self.pin).ok_or_else(|| invalid("the certificate of the journal"))?;
                let name = ServerName::try_from(host.to_owned()).map_err(|_| invalid("the host of the journal"))?;
                let stream = within(TcpStream::connect((reached, address.port_u16().unwrap_or(443)))).await?;
                let stream = within(TlsConnector::from(Arc::new(tls)).connect(name, stream)).await?;

                answered(within(dial(stream, &format!("wss://{authority}{PATH}"), self.key)).await?, &project, quiet)
                    .await
            }
            _ => Err(invalid("the address of the journal")),
        }
    }
}

async fn dial<S: AsyncRead + AsyncWrite + Unpin>(stream: S, address: &str, key: &str) -> io::Result<Carrier<S>> {
    let mut request = address.into_client_request().map_err(|_| invalid("the address of the journal"))?;
    let key = format!("Bearer {key}").parse().map_err(|_| invalid("the key"))?;

    request.headers_mut().insert("authorization", key);

    Carrier::dial(stream, request).await
}

async fn answered<S: AsyncRead + AsyncWrite + Unpin>(
    mut stream: S,
    project: &Arc<Project>,
    quiet: Duration,
) -> io::Result<()> {
    while let Ok(asked) = timeout(quiet, read_frame(&mut stream, QUESTION_BYTES_MOST)).await {
        let Some(question) = asked? else { break };
        let project = Arc::clone(project);
        let reply = files::within(ANSWER_LIMIT, move || serde_json::to_vec(&answer(&project, &question)))??;

        write_frame(&mut stream, &reply).await?;
    }

    Ok(())
}

async fn within<T>(work: impl Future<Output = io::Result<T>>) -> io::Result<T> {
    timeout(PATIENCE, work).await.unwrap_or_else(|_| Err(io::ErrorKind::TimedOut.into()))
}

fn invalid(what: &str) -> io::Error {
    io::Error::new(io::ErrorKind::InvalidInput, format!("{what} cannot be used"))
}
