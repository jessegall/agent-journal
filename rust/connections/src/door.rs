//! The private listener that accepts upgrades from the journal's front doors.

use std::sync::Arc;
use std::time::Duration;

use http::{HeaderMap, StatusCode};
use journal_socket::Carrier;
use journal_socket::tungstenite::handshake::server::{ErrorResponse, Request, Response};
use tokio::net::{TcpListener, TcpStream};
use tokio::sync::{OwnedSemaphorePermit, Semaphore};
use tokio::time::{Instant, timeout_at};

use crate::folders::PATH as FOLDER_PATH;
use crate::http_link::HttpLink;
use crate::{Arrival, Connections, Folders, Journal, Pass, proof};

/// Serves the front doors until the listener is stopped.
pub async fn listen<J: Journal>(listener: TcpListener, service: Arc<Connections<J>>, folders: Arc<Folders>) {
    let upgrading = Arc::new(Semaphore::new(100));

    loop {
        let stream = match listener.accept().await {
            Ok((stream, _)) => stream,
            Err(_) => {
                tokio::time::sleep(Duration::from_millis(100)).await;

                continue;
            }
        };
        let Ok(place) = upgrading.clone().try_acquire_owned() else { continue };

        service.start(accept(stream, service.clone(), folders.clone(), place));
    }
}

/// Who was let in by the headers of the upgrade.
enum Admitted {
    /// A machine, which still has to prove its key.
    Machine(Arrival, Pass),
    /// The program that reads this folder.
    Folder(String),
}

async fn accept<J: Journal>(
    stream: TcpStream,
    service: Arc<Connections<J>>,
    folders: Arc<Folders>,
    place: OwnedSemaphorePermit,
) {
    let until = Instant::now() + proof::PATIENCE;
    let mut admitted = None;
    let authorize = |request: &Request, response: Response| {
        if request.uri().path_and_query().is_some_and(|target| target.as_str() == "/connect") {
            let headers = request.headers();
            let hosts = values(headers, "host");
            let doors = values(headers, "journal-door");
            let callers = values(headers, "journal-caller");

            if let [host] = hosts.as_slice() {
                admitted =
                    service.admit(&doors, host, &callers).map(|(arrival, pass)| Admitted::Machine(arrival, pass));
            }
        } else if request.uri().path_and_query().is_some_and(|target| target.as_str() == FOLDER_PATH)
            && let [key] = values(request.headers(), "authorization").as_slice()
        {
            admitted = key.strip_prefix("Bearer ").and_then(|key| folders.admit(key)).map(Admitted::Folder);
        }

        if admitted.is_some() {
            Ok(response)
        } else {
            let mut answer = ErrorResponse::new(None);
            *answer.status_mut() = StatusCode::NOT_FOUND;

            Err(answer)
        }
    };
    let Ok(Ok(carrier)) = timeout_at(until, Carrier::accept(stream, authorize)).await else { return };
    let (arrival, pass) = match admitted {
        Some(Admitted::Machine(arrival, pass)) => (arrival, pass),
        Some(Admitted::Folder(folder)) => {
            drop(place);

            return folders.serve(folder, carrier).await;
        }
        None => return,
    };

    service
        .meet_before(carrier, arrival, pass, until, |proven| async move {
            let link = HttpLink::open(proven.stream).await;
            drop(place);

            link
        })
        .await;
}

fn values<'a>(headers: &'a HeaderMap, name: &'static str) -> Vec<&'a str> {
    headers.get_all(name).iter().map(|value| value.to_str().unwrap_or_default()).collect()
}
