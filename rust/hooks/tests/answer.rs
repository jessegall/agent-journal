//! A hook is answered here when all lies ready, and by PHP in every other case. These need a Postgres with the tables of
//! PHP, where the settings `DB_HOST` and the others of the journal say: `cargo test -p hooks -- --include-ignored`.

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

mod common;

use std::time::Duration;

use laravel::http::client;
use laravel::testing::{MakesHttpRequests, TestResponse};
use laravel::{Application, crypt, db, str};
use serde_json::{Value, json};
use sha2::{Digest, Sha256};

/// An agent of the trial with its open run.
struct Agent {
    token: String,
    actor_id: String,
    run_id: String,
}

impl Agent {
    /// Opens the run of a new agent.
    async fn open() -> Self {
        let agent = Self {
            token: str::ulid().to_string(),
            actor_id: str::ulid().to_string().to_lowercase(),
            run_id: str::ulid().to_string().to_lowercase(),
        };
        let hash: String = Sha256::digest(agent.token.as_bytes()).iter().map(|byte| format!("{byte:02x}")).collect();
        let (run_id, actor_id) = (&agent.run_id, &agent.actor_id);

        let php = db::connection(common::PHP).unwrap();

        db::query!(
            php,
            "INSERT INTO driver_runs (id, actor_id, subject, driver, type, token_hash, is_ended, created_at, updated_at)
            VALUES ({run_id}, {actor_id}, 'inbox:1', 'claude', 'terminal', {hash}, false, now(), now())"
        )
        .insert()
        .await
        .unwrap();

        agent
    }

    /// Gives the agent a card with the rules of one state.
    async fn prepare(&self, rules: Value, is_stale: bool) {
        let id = str::ulid().to_string().to_lowercase();
        let actor_id = &self.actor_id;
        let card = json!({ "runId": self.run_id, "frames": [{ "rules": rules }], "journalToolTypes": [] }).to_string();

        let php = db::connection(common::PHP).unwrap();

        db::query!(
            php,
            "INSERT INTO tool_cards (id, actor_id, card, is_stale, created_at, updated_at)
            VALUES ({id}, {actor_id}, {card}, {is_stale}, now(), now())"
        )
        .insert()
        .await
        .unwrap();
    }

    /// Sends a hook about an edit of the agent under the name.
    async fn send(&self, app: &Application, event: &str, key: &str) -> TestResponse {
        self.send_tool(app, event, key, "Edit", json!({ "file_path": "/work/app/a.go" })).await
    }

    /// Has the agent run a shell line.
    async fn run(&self, app: &Application, key: &str, command: &str) -> Value {
        let input = json!({ "command": command, "description": "Try it" });

        self.send_tool(app, "PreToolUse", key, "Bash", input).await.assert_ok().json().clone()
    }

    async fn send_tool(&self, app: &Application, event: &str, key: &str, tool: &str, input: Value) -> TestResponse {
        let hook = json!({
            "hook_event_name": event,
            "session_id": "session-1",
            "cwd": "/work/app",
            "permission_mode": "bypassPermissions",
            "tool_name": tool,
            "tool_input": input,
            "tool_use_id": "toolu_1",
        });

        app.post("/hooks/claude").token(&self.token).header("Journal-Hook-Key", key).json(hook).await
    }

    /// Handles what waits, as PHP does.
    async fn handle(&self) {
        let actor_id = &self.actor_id;

        let php = db::connection(common::PHP).unwrap();

        db::query!(php, "DELETE FROM hook_events WHERE actor_id = {actor_id}").delete().await.unwrap();
    }

    /// What waits for PHP, the first that came on top.
    async fn waiting(&self) -> Vec<Value> {
        let actor_id = &self.actor_id;
        let php = db::connection(common::PHP).unwrap();
        let payloads = db::query!(php, "SELECT payload FROM hook_events WHERE actor_id = {actor_id} ORDER BY id")
            .select_as::<String>()
            .await
            .unwrap();

        payloads.iter().map(|text| serde_json::from_str(&crypt::decrypt_string(text).unwrap()).unwrap()).collect()
    }
}

/// A rule for every tool.
fn rule(effect: &str, text: Option<&str>) -> Value {
    json!([{
        "type": effect,
        "condition": {
            "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [], "folders": [],
            "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValue": null,
        },
        "text": text,
        "key": text.map(|_| "text-1"),
    }])
}

/// Has PHP answer every hook that is passed on in its own words.
fn php_answers() -> client::HttpFake {
    client::fake().with("*", json!({ "exitCode": 0, "stdout": "PHP" }))
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_tool_is_answered_from_the_card_and_waits_for_php(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;

    agent.prepare(rule("text", Some("A message waits.")), false).await;

    let reply: Value = agent.send(&app, "PreToolUse", "one").await.assert_ok().json();
    let printed: Value = serde_json::from_str(reply["stdout"].as_str().unwrap()).unwrap();
    let waiting = agent.waiting().await;

    assert_eq!(printed["hookSpecificOutput"]["additionalContext"], "A message waits.");
    assert_eq!(waiting.len(), 1);
    assert_eq!(waiting[0]["call"]["tool_name"], "Edit");
    assert_eq!(waiting[0]["textKeys"], json!(["text-1"]));
    assert_eq!(waiting[0]["response"]["decision"], "neutral");
    assert!(waiting[0]["cameAt"].as_u64().unwrap() > 0);
    assert!(waiting[0]["waitedMs"].as_u64().unwrap() < 5000);
    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_refusal_ends_with_the_code_that_stops_the_tool(app: Application) -> laravel::Result<()> {
    let agent = Agent::open().await;

    agent.prepare(rule("deny", Some("<<tool>> has to wait.")), false).await;

    let reply: Value = agent.send(&app, "PreToolUse", "one").await.assert_ok().json();

    assert_eq!(reply, json!({ "stderr": "Edit has to wait.", "exitCode": 2 }));
    assert_eq!(agent.waiting().await[0]["response"]["reason"], "Edit has to wait.");

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_hook_sent_again_gets_the_same_answer_and_is_written_down_once(app: Application) -> laravel::Result<()> {
    let agent = Agent::open().await;

    agent.prepare(rule("deny", Some("Not now.")), false).await;

    let first: Value = agent.send(&app, "PreToolUse", "one").await.assert_ok().json();
    let again: Value = agent.send(&app, "PreToolUse", "one").await.assert_ok().json();

    assert_eq!(first, again);
    assert_eq!(agent.waiting().await.len(), 1);

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_tool_waits_until_php_is_done_with_the_one_before(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;

    agent.prepare(json!([]), false).await;
    agent.send(&app, "PreToolUse", "one").await.assert_ok();

    // The end of a tool is never held up.
    let finished: Value = agent.send(&app, "PostToolUse", "two").await.assert_ok().json();

    assert_eq!(finished, json!({ "exitCode": 0 }));

    let next = agent.send(&app, "PreToolUse", "three");
    let handled = async {
        tokio::time::sleep(Duration::from_millis(40)).await;

        assert_eq!(agent.waiting().await.len(), 2);

        agent.handle().await;
    };
    let (next, ()) = tokio::join!(next, handled);

    assert_eq!(next.assert_ok().json(), json!({ "exitCode": 0 }));
    assert_eq!(agent.waiting().await.len(), 1);
    php.assert_nothing_sent();

    Ok(())
}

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

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn php_answers_without_a_card_that_holds(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let (without, stale, left) = (Agent::open().await, Agent::open().await, Agent::open().await);

    stale.prepare(json!([]), true).await;
    left.prepare(rule("leave_to_states", None), false).await;

    for agent in [&without, &stale, &left] {
        let reply: Value = agent.send(&app, "PreToolUse", "one").await.assert_ok().json();

        assert_eq!(reply["stdout"], "PHP");
        assert!(agent.waiting().await.is_empty());
    }

    php.assert_sent_count(3);

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn php_never_packs_a_reply_that_is_read_here(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;
    let hook = json!({ "hook_event_name": "PreToolUse", "tool_name": "Edit", "tool_use_id": "toolu_1" });

    app.post("/hooks/claude")
        .token(&agent.token)
        .header("Accept-Encoding", "gzip")
        .header("Journal-Hook-Key", "one")
        .json(hook)
        .await
        .assert_ok();

    php.assert_sent(|sent| sent.header("journal-hook-key") == Some("one") && sent.header("accept-encoding").is_none());

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_shell_line_runs_in_the_wrapper_with_ids_php_can_read(app: Application) -> laravel::Result<()> {
    let agent = Agent::open().await;

    agent.prepare(shell_rule(), false).await;

    let reply = agent.run(&app, "one", "ls -la src && cat go.mod").await;
    let printed: Value = serde_json::from_str(reply["stdout"].as_str().unwrap()).unwrap();
    let line = printed["hookSpecificOutput"]["updatedInput"]["command"].as_str().unwrap().to_owned();
    let event = agent.waiting().await.remove(0);
    let segments = event["segments"].as_array().unwrap();

    assert_eq!(reply["isReadOnly"], true);
    assert_eq!(printed["hookSpecificOutput"]["updatedInput"]["timeout"], 30000);
    assert_eq!(event["response"]["shellCommand"], line.as_str());
    assert_eq!(segments.len(), 2);
    assert_eq!(segments[1]["text"], "cat go.mod");

    for segment in segments {
        assert!(line.contains(segment["id"].as_str().unwrap()));
    }

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_test_or_a_build_belongs_in_a_process_in_every_language(app: Application) -> laravel::Result<()> {
    for command in ["mvn verify", "go test ./...", "cd app && npm run build", "dotnet test", "cargo test"] {
        let agent = Agent::open().await;

        agent.prepare(shell_rule(), false).await;

        let reply = agent.run(&app, "one", command).await;

        assert_eq!(reply, json!({ "stderr": "Start it as a process.", "exitCode": 2 }), "{command}");
    }

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn php_looks_at_a_line_that_is_not_wholly_clear(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let secret = format!("curl -H [[{}:{}]] example.com", "secret", str::ulid().to_string().to_lowercase());
    let lines =
        ["sleep 30", "pkill node", "frobnicate --all", secret.as_str(), "eslint src/a.ts", "echo 'never closed"];

    for command in lines {
        let agent = Agent::open().await;

        agent.prepare(shell_rule(), false).await;

        assert_eq!(agent.run(&app, "one", command).await["stdout"], "PHP", "{command}");
        assert!(agent.waiting().await.is_empty(), "{command}");
    }

    php.assert_sent_count(lines.len());

    Ok(())
}

/// The rule for the shell of an agent that may go where it wants.
fn shell_rule() -> Value {
    let mut rules = rule("shell_line", Some("Start it as a process."));

    rules[0]["condition"]["types"] = json!(["shell"]);
    rules[0]["key"] = Value::Null;

    rules
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn hooks_come_here_while_the_setting_is_on(app: Application) -> laravel::Result<()> {
    let php = db::connection(common::PHP)?;

    db::query!(php, "DELETE FROM setting_values WHERE key = 'hooks.prepare_answers'").delete().await?;
    app.get("/takes-hooks").await.assert_status(503);

    for (value, status) in [("true", 204), ("false", 503)] {
        let id = str::ulid().to_string().to_lowercase();

        db::query!(
            php,
            "INSERT INTO setting_values (id, key, value, created_at, updated_at)
            VALUES ({id}, 'hooks.prepare_answers', {value}::json, now(), now())
            ON CONFLICT (key) DO UPDATE SET value = excluded.value"
        )
        .insert()
        .await?;

        app.get("/takes-hooks").await.assert_status(status);
    }

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn the_program_cannot_open_what_it_does_not_need(_app: Application) -> laravel::Result<()> {
    let refused = [
        db::query!("SELECT email FROM users").statement().await.is_err(),
        db::query!("SELECT value FROM setting_values").statement().await.is_err(),
        db::query!("SELECT subject FROM driver_runs").statement().await.is_err(),
        db::query!("SELECT payload FROM hook_events").statement().await.is_err(),
        db::query!("DELETE FROM hook_events").statement().await.is_err(),
        db::query!("UPDATE driver_runs SET is_ended = true").statement().await.is_err(),
        db::query!("CREATE TABLE own (id int)").statement().await.is_err(),
        db::query!("SELECT pg_read_file('/etc/passwd')").statement().await.is_err(),
    ];

    assert_eq!(refused, [true; 8]);

    Ok(())
}
