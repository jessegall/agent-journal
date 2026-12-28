//! The run of an agent that sent a request, known by its token.

use laravel::db;

use crate::digest::hash_of;

/// The run of an agent.
#[derive(Debug, db::FromRow)]
pub struct Run {
    pub id: String,
    pub actor_id: String,
}

/// The open run the token belongs to, its newest when an earlier one had the same.
pub async fn open_run_of(token: &str) -> laravel::Result<Option<Run>> {
    let token_hash = hash_of(token.as_bytes());
    let run = db::query!(
        "SELECT id::text, actor_id::text FROM driver_runs
        WHERE NOT is_ended AND (token_hash = {token_hash} OR reused_token_hash = {token_hash})
        ORDER BY created_at DESC, id DESC LIMIT 1"
    )
    .select_one_as()
    .await?;

    Ok(run)
}
