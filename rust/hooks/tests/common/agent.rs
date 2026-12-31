//! An agent as the tests play it, and what PHP says to its hooks.

use laravel::http::client;
use laravel::testing::{MakesHttpRequests, TestResponse};
use laravel::{Application, crypt, db, str};
use serde_json::{Value, json};
use sha2::{Digest, Sha256};

/// An agent of the trial with its open run.
pub struct Agent {
    pub token: String,
    pub actor_id: String,
    pub run_id: String,
}

impl Agent {
    /// Opens the run of a new agent.
    pub async fn open() -> Self {
        let agent = Self {
            token: str::ulid().to_string(),
            actor_id: str::ulid().to_string().to_lowercase(),
            run_id: str::ulid().to_string().to_lowercase(),
        };
        let hash: String = Sha256::digest(agent.token.as_bytes()).iter().map(|byte| format!("{byte:02x}")).collect();
        let (run_id, actor_id) = (&agent.run_id, &agent.actor_id);

        let php = db::connection(super::PHP).unwrap();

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

    /// Has the program answer this run by itself also while it has no card that holds.
    pub async fn guard(&self) {
        let run_id = &self.run_id;
        let php = db::connection(super::PHP).unwrap();

        db::query!(php, "UPDATE driver_runs SET is_guarded = true, working_folder = '/work/app' WHERE id = {run_id}")
            .update()
            .await
            .unwrap();
    }

    /// Gives the agent a card with the rules of one state.
    pub async fn prepare(&self, rules: Value, is_stale: bool) {
        self.prepare_for(&self.run_id, rules, is_stale).await;
    }

    /// Gives the agent a card that was written for the run.
    pub async fn prepare_for(&self, run_id: &str, rules: Value, is_stale: bool) {
        let id = str::ulid().to_string().to_lowercase();
        let actor_id = &self.actor_id;
        let card = json!({ "runId": run_id, "frames": [{ "rules": rules }], "journalToolTypes": [] }).to_string();

        let php = db::connection(super::PHP).unwrap();

        db::query!(
            php,
            "INSERT INTO tool_cards (id, actor_id, card, is_stale, created_at, updated_at)
            VALUES ({id}, {actor_id}, {card}, {is_stale}, now(), now())
            ON CONFLICT (actor_id) DO UPDATE SET card = excluded.card, is_stale = excluded.is_stale"
        )
        .insert()
        .await
        .unwrap();
    }

    /// Puts on the card what a refusal says while PHP has yet to handle what could lift it.
    pub async fn says_while_behind(&self, rules: Value, sentence: &str) {
        self.prepare(rules.clone(), false).await;

        let actor_id = &self.actor_id;
        let card = json!({
            "runId": self.run_id, "frames": [{ "rules": rules }], "journalToolTypes": [], "catchingUp": sentence,
        })
        .to_string();
        let php = db::connection(super::PHP).unwrap();

        db::query!(php, "UPDATE tool_cards SET card = {card} WHERE actor_id = {actor_id}").update().await.unwrap();
    }

    /// Sends a hook about an edit of the agent under the name.
    pub async fn send(&self, app: &Application, event: &str, key: &str) -> TestResponse {
        self.send_tool(app, event, key, "Edit", json!({ "file_path": "/work/app/a.go" })).await
    }

    /// Has the agent run a shell line.
    pub async fn run(&self, app: &Application, key: &str, command: &str) -> Value {
        let input = json!({ "command": command, "description": "Try it" });

        self.send_tool(app, "PreToolUse", key, "Bash", input).await.assert_ok().json().clone()
    }

    pub async fn send_tool(&self, app: &Application, event: &str, key: &str, tool: &str, input: Value) -> TestResponse {
        self.post(app, "claude", key, &self.hook(event, tool, &input)).await
    }

    /// Sends the hook of the program under the name.
    pub async fn post(&self, app: &Application, program: &str, key: &str, hook: &Value) -> TestResponse {
        app.post(format!("/hooks/{program}")).token(&self.token).header("Journal-Hook-Key", key).json(hook).await
    }

    /// The hook about a tool of the agent.
    pub fn hook(&self, event: &str, tool: &str, input: &Value) -> Value {
        json!({
            "hook_event_name": event,
            "session_id": "session-1",
            "cwd": "/work/app",
            "permission_mode": "bypassPermissions",
            "tool_name": tool,
            "tool_input": input,
            "tool_use_id": "toolu_1",
        })
    }

    /// Handles what waits, as PHP does.
    pub async fn handle(&self) {
        let actor_id = &self.actor_id;

        let php = db::connection(super::PHP).unwrap();

        db::query!(php, "DELETE FROM hook_events WHERE actor_id = {actor_id}").delete().await.unwrap();
    }

    /// What waits for PHP, the first that came on top.
    pub async fn waiting(&self) -> Vec<Value> {
        let actor_id = &self.actor_id;
        let php = db::connection(super::PHP).unwrap();
        let payloads = db::query!(php, "SELECT payload FROM hook_events WHERE actor_id = {actor_id} ORDER BY id")
            .select_as::<String>()
            .await
            .unwrap();

        payloads.iter().map(|text| serde_json::from_str(&crypt::decrypt_string(text).unwrap()).unwrap()).collect()
    }
}

/// Has PHP answer every hook that is passed on in its own words.
pub fn php_answers() -> client::HttpFake {
    client::fake().with("*", json!({ "exitCode": 0, "stdout": "PHP" }))
}

/// A rule for every tool.
pub fn rule(effect: &str, text: Option<&str>) -> Value {
    json!([{
        "type": effect,
        "condition": {
            "origin": "anywhere", "types": [], "journalTools": [], "exceptJournalTools": [], "folders": [],
            "isToolSearchLeftOut": false, "exceptToolsGiven": [], "givenValues": [],
        },
        "text": text,
        // As PHP writes it: only a text has a key, and a refusal that lifts once something is read.
        "key": text.filter(|_| effect == "text").map(|_| "text-1"),
    }])
}
