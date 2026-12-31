//! The program that reads the files of a project, as PHP gets it to start it in the Docker of the agents.

use std::path::PathBuf;

use laravel::OrAbort;
use laravel::http::{IntoResponse, Request, Response};

/// Where the image has the program.
const USUAL_PLACE: &str = "/usr/local/lib/journal-files";

/// Gives the bytes of the program.
pub async fn give(_: Request) -> laravel::Result<Response> {
    let place = std::env::var_os("JOURNAL_FILES_PROGRAM").map_or_else(|| PathBuf::from(USUAL_PLACE), PathBuf::from);
    let program = tokio::fs::read(place).await.ok().or_abort(503)?;

    Ok(([("content-type", "application/octet-stream")], program).into_response())
}
