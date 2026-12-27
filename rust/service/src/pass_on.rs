//! Passes a request on to PHP, and gives back what PHP answers.

use std::time::Duration;

use laravel::OrAbort;
use laravel::http::{IntoResponse, Request, Response, StatusCode, client};

/// Where PHP answers, inside the network of the journal.
const ADDRESS: &str = "JOURNAL_APP_ADDRESS";

/// Where that is unless the setting says otherwise.
const USUAL_ADDRESS: &str = "http://app:54706";

/// How long PHP may take, longer than the hook script waits.
const PATIENCE: Duration = Duration::from_secs(120);

/// The headers that belong to one connection, or that the client writes itself. A packed reply is among them: it is read
/// as text here, and the front door packs the one it gives.
const OWN_HEADERS: [&str; 7] =
    ["accept-encoding", "connection", "content-length", "content-type", "host", "keep-alive", "transfer-encoding"];

/// Sends the body to the path of PHP with the headers of the request, and answers with the status and the body PHP gives.
/// While PHP cannot be reached, as when it starts again after an update, the status is the one at which a sender tries
/// again.
pub async fn pass_on(request: &Request, path: &str, body: &[u8]) -> laravel::Result<Response> {
    let answered = client::post(address_of(path))
        .headers(headers_of(request))
        .timeout(PATIENCE)
        .body(body.to_vec(), "application/json")
        .await
        .ok()
        .or_abort(503)?;
    let status = StatusCode::from_u16(answered.status().as_u16()).ok().or_abort(502)?;
    let text = answered.text().into_owned();

    Ok((status, [("content-type", "application/json")], text).into_response())
}

/// Goes on when PHP lets the key of the request in at the path, and otherwise ends with the status PHP gives.
pub async fn confirm_key(request: &Request, path: &str) -> laravel::Result<()> {
    let answered =
        client::get(address_of(path)).headers(headers_of(request)).timeout(PATIENCE).await.ok().or_abort(503)?;
    let status = answered.status().as_u16();

    (200..300).contains(&status).then_some(()).or_abort(status)
}

/// The address of the path at PHP.
fn address_of(path: &str) -> String {
    let address = std::env::var(ADDRESS).unwrap_or_else(|_| USUAL_ADDRESS.to_owned());

    format!("{address}/{path}")
}

/// The headers of the request that go on to PHP.
fn headers_of(request: &Request) -> impl Iterator<Item = (String, String)> {
    request
        .headers()
        .iter()
        .filter(|(name, _)| !OWN_HEADERS.contains(&name.as_str()))
        .filter_map(|(name, value)| Some((name.as_str().to_owned(), value.to_str().ok()?.to_owned())))
}
