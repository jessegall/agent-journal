//! Takes the report of the files a command changed, works out the lines and lets PHP record them.

use laravel::OrAbort;
use laravel::http::{Request, Response};
use tokio::task::spawn_blocking;

use crate::place::{Place, Turn};
use crate::report::Report;

/// Where PHP records the edits of a run.
pub const PATH: &str = "file-changes";

/// The one place all reports share.
pub static PLACE: Place = Place::new();

/// Answers once PHP recorded the edits, so whoever sent the report knows that none is lost. PHP looks whose they are, by the
/// key the report came with. The turn ends with the work itself, also when the sender is gone by then, and is not held
/// while PHP records.
pub async fn record(request: Request) -> laravel::Result<Response> {
    let body = request.content().or_abort(400)?.to_vec();
    let turn = PLACE.take_turn().await?;
    let edits = spawn_blocking(move || edits_in(&body, turn)).await.ok().flatten().or_abort(422)?;

    service::pass_on(&request, PATH, &edits).await
}

/// The edits of the report as PHP reads them, for which the turn is held; none when the report cannot be read or names too
/// many files.
fn edits_in(body: &[u8], _turn: Turn<'_>) -> Option<Vec<u8>> {
    let report: Report = serde_json::from_slice(body).ok()?;

    serde_json::to_vec(&report.into_edits()?).ok()
}
