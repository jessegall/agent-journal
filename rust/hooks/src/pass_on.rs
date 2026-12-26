//! Passes a hook on to PHP, and gives back what PHP answers.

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

/// Sends the hook as it came, and answers with the status and the body PHP gives. While PHP cannot be reached, as when it
/// starts again after an update, the answer has the status at which the hook script tries again.
pub async fn pass_on(request: &Request, provider: &str, body: &[u8]) -> laravel::Result<Response> {
    let address = std::env::var(ADDRESS).unwrap_or_else(|_| USUAL_ADDRESS.to_owned());
    let headers = request
        .headers()
        .iter()
        .filter(|(name, _)| !OWN_HEADERS.contains(&name.as_str()))
        .filter_map(|(name, value)| Some((name.as_str().to_owned(), value.to_str().ok()?.to_owned())));

    let answered = client::post(format!("{address}/hooks/{provider}"))
        .headers(headers)
        .timeout(PATIENCE)
        .body(body.to_vec(), "application/json")
        .await
        .ok()
        .or_abort(503)?;
    let status = StatusCode::from_u16(answered.status().as_u16()).ok().or_abort(502)?;
    let text = answered.text().into_owned();

    Ok((status, [("content-type", "application/json")], text).into_response())
}
