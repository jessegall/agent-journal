//! The report of a shell line that ran on the machine of a user: when each part of it started, and how it ended.
//!
//! It is written down behind the hooks of its agent, so PHP always knows the line once it comes to the report.

use laravel::http::{IntoResponse, Request, Response, StatusCode};
use laravel::{OrAbort, crypt, db, str};
use serde::Deserialize;
use serde_json::{Value, json};

use crate::answer::signal_waiting;
use crate::digest::hash_of;

/// What a report says (App\Engine\Shell\Segments\Data\RecordShellSegmentRunsData).
#[derive(Deserialize)]
struct Report {
    runs: Vec<Part>,
}

/// One part of the line. Only its shape counts here: PHP reads the values.
#[derive(Deserialize)]
#[serde(rename_all = "camelCase")]
#[expect(dead_code, reason = "a report with another shape is left to PHP, which says what is wrong with it")]
struct Part {
    segment: String,
    started_at: f64,
    stopped_at: Option<f64>,
    exit_code: Option<i64>,
}

/// The run of the agent that ran the line.
#[derive(Debug, db::FromRow)]
struct Run {
    id: String,
    actor_id: String,
}

/// Keeps the report in the request for PHP. One it cannot place goes to PHP, which refuses it or knows the run.
pub async fn keep(request: Request) -> laravel::Result<Response> {
    let body = request.content().or_abort(400)?;

    match is_kept(&request, body).await {
        Ok(true) => return Ok(StatusCode::NO_CONTENT.into_response()),
        Ok(false) => {}
        Err(fault) => tracing::error!(%fault, "The report of a shell line could not be kept here and goes to PHP."),
    }

    service::pass_on(&request, "shell-segments/line", body).await
}

/// Writes the report down; not one with another shape, or of a run that is not open.
async fn is_kept(request: &Request, body: &[u8]) -> laravel::Result<bool> {
    let (Some(token), Ok(report)) = (request.bearer_token(), serde_json::from_slice::<Report>(body)) else {
        return Ok(false);
    };
    let Some(run) = run_of(&hash_of(token.as_bytes())).await? else {
        return Ok(false);
    };

    if report.runs.is_empty() {
        return Ok(true);
    }

    let hook_id = str::ulid().to_string();
    let (run_id, actor_id) = (&run.id, &run.actor_id);
    let sent: Value = serde_json::from_slice(body)?;
    let payload = crypt::encrypt_string(&json!({ "report": sent }).to_string())?;

    db::query!(
        "INSERT INTO hook_events (hook_id, run_id, actor_id, payload, created_at)
        VALUES ({hook_id}, {run_id}, {actor_id}, {payload}, now())"
    )
    .insert()
    .await?;

    signal_waiting(actor_id);

    Ok(true)
}

/// The open run the token belongs to, its newest when an earlier one had the same.
async fn run_of(token_hash: &str) -> laravel::Result<Option<Run>> {
    let run = db::query!(
        "SELECT id::text, actor_id::text FROM driver_runs
        WHERE NOT is_ended AND (token_hash = {token_hash} OR reused_token_hash = {token_hash})
        ORDER BY created_at DESC, id DESC LIMIT 1"
    )
    .select_one_as()
    .await?;

    Ok(run)
}
