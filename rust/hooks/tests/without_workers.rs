//! What the program does while no worker of PHP runs. It remembers that for a while, so this test has a process of its own.
//! It needs a Postgres, where the settings `DB_HOST` and the others of the journal say:
//! `cargo test -p hooks -- --include-ignored`.

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

mod common;

use std::time::Duration;

use common::agent::{Agent, php_answers};
use laravel::Application;
use serde_json::json;

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn php_answers_when_nobody_handles_the_tool_before(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;

    agent.prepare(json!([]), false).await;
    agent.send(&app, "PreToolUse", "one").await.assert_ok();

    // Once the hook waits, the clock runs ahead: only the looks at the database are left.
    let (next, ()) = tokio::join!(agent.send(&app, "PreToolUse", "two"), async {
        tokio::time::sleep(Duration::from_millis(40)).await;
        tokio::time::pause();
    });

    assert_eq!(next.assert_ok().json()["stdout"], "PHP");
    php.assert_sent_count(1);

    Ok(())
}
