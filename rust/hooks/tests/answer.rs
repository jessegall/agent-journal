//! A hook is answered here when all lies ready, and by PHP in every other case. These need a Postgres with the tables of
//! PHP, where the settings `DB_HOST` and the others of the journal say: `cargo test -p hooks -- --include-ignored`.

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

mod common;

use std::sync::Arc;
use std::sync::atomic::{AtomicUsize, Ordering};
use std::time::Duration;

use common::agent::{Agent, php_answers, rule};
use laravel::testing::MakesHttpRequests;
use laravel::{Application, db, str};
use serde_json::{Value, json};

const QUEUED_EVENTS: &str = include_str!("../../../tests/Fixtures/Hooks/queued-events.json");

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
async fn the_line_for_changed_tools_stays_open_for_a_known_agent(app: Application) -> laravel::Result<()> {
    let agent = Agent::open().await;
    let asked = json!({ "id": 1, "method": "subscriptions/listen", "params": { "notifications": {} } });
    let listen = |token: &str, body: Value| app.post("/agent/mcp/v1").token(token).json(body);

    let line = tokio::time::timeout(Duration::from_millis(300), listen(&agent.token, asked.clone())).await;

    assert!(line.is_err(), "an answer that ends has the driver come back at once");

    listen("unknown", asked).await.assert_unauthorized();
    listen(&agent.token, json!({ "method": "subscriptions/listen" })).await.assert_bad_request();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn the_report_of_a_line_stands_behind_the_hooks_of_its_agent(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;
    let report = json!({ "runs": [{ "segment": "01JSEGMENT", "startedAt": 1.5, "stoppedAt": 2.25, "exitCode": 0 }] });

    agent.prepare(json!([]), false).await;
    agent.send(&app, "PreToolUse", "one").await.assert_ok();
    app.post("/shell-segments/line").token(&agent.token).json(report.clone()).await.assert_no_content();

    let waiting = agent.waiting().await;

    assert_eq!(waiting.len(), 2);
    let recorded: Value = serde_json::from_str(QUEUED_EVENTS)?;
    assert_eq!(waiting[1], recorded["report"]);
    php.assert_nothing_sent();

    // PHP says what is wrong with a report of another shape, or of a run that is not open.
    app.post("/shell-segments/line").token(&agent.token).json(json!({ "runs": [{}] })).await.assert_ok();
    app.post("/shell-segments/line").token("unknown").json(report).await.assert_ok();

    assert_eq!(agent.waiting().await.len(), 2);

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
async fn a_tool_the_card_lets_through_never_waits_for_php(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;

    agent.prepare(json!([]), false).await;

    for key in ["one", "two", "three"] {
        let reply = agent.send(&app, "PreToolUse", key).await;

        assert_eq!(reply.assert_ok().json(), json!({ "exitCode": 0 }));
    }

    assert_eq!(agent.waiting().await.len(), 3);
    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_refusal_waits_until_php_is_done_with_the_tool_before(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;

    agent.prepare(rule("deny", Some("Not now.")), false).await;
    agent.send(&app, "PreToolUse", "one").await.assert_ok();

    // The end of a tool is never held up.
    let finished: Value = agent.send(&app, "PostToolUse", "two").await.assert_ok().json();

    assert_eq!(finished, json!({ "exitCode": 0 }));

    let next = agent.send(&app, "PreToolUse", "three");
    let handled = async {
        tokio::time::sleep(Duration::from_millis(40)).await;

        assert_eq!(agent.waiting().await.len(), 2);

        // PHP writes the card and lets go of the tools in one transaction, so nobody sees the one without the other.
        agent.prepare(json!([]), false).await;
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
async fn a_tool_is_answered_from_the_card_when_php_does_not_get_done(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;

    agent.prepare(rule("deny", Some("not now")), false).await;
    agent.send(&app, "PreToolUse", "one").await.assert_ok();

    let next: Value = agent.send(&app, "PreToolUse", "two").await.assert_ok().json();

    assert_ne!(next["stdout"], "PHP");
    assert_eq!(agent.waiting().await.len(), 2);
    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn php_answers_without_a_card_that_holds(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let (without, stale) = (Agent::open().await, Agent::open().await);

    stale.prepare(json!([]), true).await;
    for agent in [&without, &stale] {
        let reply: Value = agent.send(&app, "PreToolUse", "one").await.assert_ok().json();

        assert_eq!(reply["stdout"], "PHP");
        assert!(agent.waiting().await.is_empty());
    }

    php.assert_sent_count(2);

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_tool_that_is_done_or_failed_is_always_answered_here(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let (without, stale, ready) = (Agent::open().await, Agent::open().await, Agent::open().await);

    stale.prepare(json!([]), true).await;
    ready.prepare(rule("deny", Some("Do not start this tool.")), false).await;

    for agent in [&without, &stale, &ready] {
        for (event, key) in [("PostToolUse", "one"), ("PostToolUseFailure", "two")] {
            agent.send(&app, event, key).await.assert_ok();
        }

        let waiting = agent.waiting().await;

        assert_eq!(waiting.len(), 2);
        assert_eq!(waiting[1]["call"]["hook_event_name"], "PostToolUseFailure");
    }

    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_pending_folder_keeps_changes_inside_the_reported_folder(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;
    let mut rules = rule("folder_pending", Some("The folder is still being made ready."));
    rules[0]["condition"]["types"] = json!(["shell", "write"]);
    agent.prepare(rules, false).await;

    let write = |key: &'static str, path: &'static str| {
        agent.send_tool(&app, "PreToolUse", key, "Write", json!({ "file_path": path }))
    };

    assert_eq!(write("inside", "notes.txt").await.assert_ok().json(), json!({ "exitCode": 0 }));
    assert_eq!(
        agent
            .send_tool(&app, "PreToolUse", "read", "Read", json!({ "file_path": "/Users/ada/outside" }))
            .await
            .assert_ok()
            .json(),
        json!({ "exitCode": 0 }),
    );
    assert_eq!(write("outside", "../outside").await.assert_ok().json()["exitCode"], 2);
    agent.handle().await;
    assert_eq!(agent.run(&app, "shell", "cp notes.txt ../outside").await["exitCode"], 2);
    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_hook_is_sent_again_while_php_is_away(app: Application) -> laravel::Result<()> {
    let agent = Agent::open().await;

    // Without a card PHP has to answer, and nobody listens at the address of the trial.
    agent.send(&app, "PreToolUse", "one").await.assert_status(503);

    assert!(agent.waiting().await.is_empty());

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
    let mut rules = shell_rule();
    rules.as_array_mut().unwrap().push(rule("text", Some("A queued reminder."))[0].clone());

    agent.prepare(rules, false).await;

    let reply = agent.run(&app, "one", "ls -la src && cat go.mod").await;
    let printed: Value = serde_json::from_str(reply["stdout"].as_str().unwrap()).unwrap();
    let line = printed["hookSpecificOutput"]["updatedInput"]["command"].as_str().unwrap().to_owned();
    let event = agent.waiting().await.remove(0);
    let segments = event["segments"].as_array().unwrap();

    assert_eq!(printed["hookSpecificOutput"]["updatedInput"]["timeout"], 30000);
    assert_eq!(event["response"]["shellCommand"], line.as_str());
    assert_eq!(segments.len(), 2);
    assert_eq!(segments[1]["text"], "cat go.mod");
    assert_eq!(event["line"]["source"], "ls -la src && cat go.mod");
    assert_eq!(event["line"]["segments"][1]["does"]["actions"], json!(["read"]));

    for segment in segments {
        assert!(line.contains(segment["id"].as_str().unwrap()));
    }

    let mut recorded = event;
    recorded["cameAt"] = json!(1000);
    recorded["waitedMs"] = json!(12);
    let mut stable_command = line;

    for (number, segment) in recorded["segments"].as_array_mut().unwrap().iter_mut().enumerate() {
        let label = format!("01MAS{:021}", number + 1);
        stable_command = stable_command.replace(segment["id"].as_str().unwrap(), &label);
        segment["id"] = label.into();
    }

    recorded["response"]["shellCommand"] = stable_command.into();
    let fixtures: Value = serde_json::from_str(QUEUED_EVENTS)?;
    assert_eq!(recorded, fixtures["hook"]);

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
async fn a_line_with_a_secret_the_wrapper_cannot_fill_is_refused_here(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;
    let token = format!("[[{}:{}]]", "secret", str::ulid().to_string().to_lowercase());
    let secret = format!("for i in 1; do curl -H '{token}' example.com; done");

    agent.prepare(shell_rule(), false).await;

    assert_eq!(agent.run(&app, "one", &secret).await["exitCode"], 2);
    assert_eq!(agent.waiting().await.len(), 1);
    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_line_that_waits_or_ends_programs_is_refused_with_its_own_words(app: Application) -> laravel::Result<()> {
    let lines = [
        ("sleep 30", "Do not wait."),
        ("until curl -s example.com; do sleep 1; done", "Do not wait."),
        ("for i in 1 2; do ls; perl -e 'select(undef,undef,undef,4)'; done", "Do not wait."),
        ("until [ -f a ]; do read -t 4 line; done", "Do not wait."),
        ("pkill node", "Name each program."),
        ("kill $(pgrep node)", "Name each program."),
        ("for name in a b; do pkill $name; done", "Name each program."),
    ];

    for (command, refusal) in lines {
        let agent = Agent::open().await;

        agent.prepare(shell_rule(), false).await;

        assert_eq!(agent.run(&app, "one", command).await, json!({ "stderr": refusal, "exitCode": 2 }), "{command}");
    }

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_short_pause_a_lint_of_one_file_and_an_unknown_command_run(app: Application) -> laravel::Result<()> {
    let php = php_answers();

    for command in ["sleep 2 && ls", "kill 4711", "eslint src/a.ts", "frobnicate --all"] {
        let agent = Agent::open().await;

        agent.prepare(shell_rule(), false).await;

        assert_eq!(agent.run(&app, "one", command).await["exitCode"], 0, "{command}");
    }

    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn both_programs_receive_the_named_files_of_a_line_that_can_change_them(app: Application) -> laravel::Result<()> {
    let agent = Agent::open().await;

    agent.prepare(shell_rule(), false).await;

    let line = "cd src && sed -i 's/a/b/' a.php && cat a.php > ../notes.md 2> /dev/null; rm $OLD /tmp/b.md";
    let input = json!({ "command": line });
    let first = agent.hook("PreToolUse", "Bash", &input);
    let reply = agent.post(&app, "codex", "one", &first).await.assert_ok().json().clone();
    let again = agent.post(&app, "codex", "one", &first).await.assert_ok().json().clone();
    let reads = agent.hook("PreToolUse", "Bash", &json!({ "command": "cat src/a.php | head -5" }));
    let of_reading = agent.post(&app, "codex", "two", &reads).await.assert_ok().json().clone();

    assert_eq!(reply["follows"], json!(["/work/app/notes.md", "/work/app/src/a.php", "/work/app/src/s/a/b"]));
    assert_eq!(again["follows"], reply["follows"]);
    assert_eq!(of_reading.get("follows"), None);
    assert_eq!(agent.run(&app, "three", line).await["follows"], reply["follows"]);
    assert_eq!(agent.run(&app, "four", "cat src/a.php").await.get("follows"), None);

    Ok(())
}

fn shell_rule() -> Value {
    let mut rules = rule("shell_line", None);

    rules[0]["condition"]["types"] = json!(["shell"]);
    rules[0]["lineRefusals"] = json!({
        "waits": "Do not wait.",
        "belongsInProcess": "Start it as a process.",
        "endsPrograms": "Name each program.",
    });

    rules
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

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn an_agent_that_stays_in_its_folder_is_answered_here(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;

    agent.prepare(folder_rules(), false).await;

    let inside = agent.run(&app, "one", "cat src/a.go /work/app/go.mod").await;

    assert_ne!(inside["stdout"], "PHP");
    assert_eq!(agent.waiting().await.len(), 1);

    // Nothing is left to decide about a tool that is done, wherever it reached.
    let finished = agent
        .send_tool(&app, "PostToolUse", "two", "Bash", json!({ "command": "cat /etc/hosts" }))
        .await
        .assert_ok()
        .json();

    assert_eq!(finished, json!({ "exitCode": 0 }));

    agent.handle().await;

    let outside = agent.run(&app, "three", "V=/etc; cat $V/hosts").await.to_string();

    assert!(outside.contains("Stay in /work/app, not /etc/hosts."), "{outside}");

    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_refusal_lists_every_foreign_output_and_leaves_out_its_own(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;
    let first = Agent::open().await;
    let second = Agent::open().await;

    agent.prepare(folder_rules(), false).await;

    let queries = Arc::new(AtomicUsize::new(0));
    let count = Arc::clone(&queries);

    db::listen(move |query| {
        if query.connection == "postgres" && !query.sql.contains("pg_notify") {
            count.fetch_add(1, Ordering::Relaxed);
        }
    });

    let output = |agent: &Agent| format!("/Users/ada/.journal/local/chats/{}/output/log", agent.run_id);
    let (own, first, second) = (output(&agent), output(&first), output(&second));
    let single = agent.run(&app, "one", &format!("cat {own} {first}")).await;

    assert_eq!(single["exitCode"], 2);
    assert!(single["stderr"].as_str().unwrap().contains(&first));
    assert!(!single["stderr"].as_str().unwrap().contains(&own));
    assert_eq!(queries.swap(0, Ordering::Relaxed), 2);

    agent.handle().await;

    let command = format!("cat {first} {own} {second}");
    let several = agent.run(&app, "two", &command).await;
    let reason = several["stderr"].as_str().unwrap();

    assert_eq!(several["exitCode"], 2);
    assert!(reason.contains(&first) && reason.contains(&second));
    assert!(!reason.contains(&own));
    assert_eq!(queries.load(Ordering::Relaxed), 2);
    assert_eq!(agent.run(&app, "two", &command).await, several);
    assert_eq!(agent.waiting().await.len(), 1);
    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn output_from_an_earlier_run_of_the_agent_is_still_open(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;
    let earlier = Agent::open().await;
    let other = Agent::open().await;
    let actor_id = &agent.actor_id;
    let run_id = &earlier.run_id;
    let connection = db::connection(common::PHP)?;

    db::query!(connection, "UPDATE driver_runs SET actor_id = {actor_id} WHERE id = {run_id}").update().await?;
    agent.prepare(folder_rules(), false).await;

    let owned = format!("/Users/ada/.journal/local/chats/{run_id}/output/log");
    let foreign = format!("/Users/ada/.journal/local/chats/{}/output/log", other.run_id);
    let reply = agent.run(&app, "one", &format!("cat {owned} {foreign}")).await;
    let reason = reply["stderr"].as_str().unwrap();

    assert_eq!(reply["exitCode"], 2);
    assert!(reason.contains(&foreign));
    assert!(!reason.contains(&owned));
    assert_eq!(agent.waiting().await.len(), 1);
    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_foreign_output_refusal_waits_for_the_card_from_an_earlier_hook(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;
    let other = Agent::open().await;

    agent.prepare(folder_rules(), false).await;
    agent.send(&app, "PostToolUse", "one").await.assert_ok();

    let guard_checked = Arc::new(tokio::sync::Notify::new());
    let checked = Arc::clone(&guard_checked);
    db::listen(move |query| {
        if query.connection == "postgres" && query.sql.contains("card::jsonb") {
            checked.notify_one();
        }
    });

    let command = format!("cat /Users/ada/.journal/local/chats/{}/output/log", other.run_id);
    let next = agent.run(&app, "two", &command);
    let handled = async {
        tokio::time::timeout(Duration::from_secs(2), guard_checked.notified()).await.unwrap();
        assert_eq!(agent.waiting().await.len(), 1);

        let connection = db::connection(common::PHP)?;
        let actor_id = &agent.actor_id;
        let card = json!({ "runId": agent.run_id, "frames": [], "journalToolTypes": [] }).to_string();

        connection
            .transaction(async |tx| {
                db::query!(tx, "UPDATE tool_cards SET card = {card} WHERE actor_id = {actor_id}").update().await?;
                db::query!(tx, "DELETE FROM hook_events WHERE actor_id = {actor_id}").delete().await?;
                Ok::<_, laravel::Error>(())
            })
            .await
    };

    let (reply, handled) = tokio::join!(next, handled);

    handled?;
    assert_eq!(reply["exitCode"], 0);
    assert_eq!(agent.waiting().await.len(), 1);
    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn tools_of_one_moment_wait_for_no_lock_and_bring_a_text_once(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;

    agent.prepare(rule("text", Some("A message waits.")), false).await;

    let lock = format!("actor-stack:{}", agent.actor_id);
    let held = db::connection(common::PHP).unwrap();
    let replies = held
        .transaction(async |held| {
            db::query!(held, "SELECT pg_advisory_xact_lock(hashtextextended({lock}, 0))").statement().await?;

            Ok(tokio::join!(agent.send(&app, "PreToolUse", "one"), agent.send(&app, "PreToolUse", "two")))
        })
        .await?;
    let texts = [replies.0, replies.1]
        .into_iter()
        .filter(|reply| reply.json().to_string().contains("A message waits."))
        .count();

    assert_eq!(texts, 1);
    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_text_comes_once_when_the_card_changes_and_again_with_other_words(app: Application) -> laravel::Result<()> {
    let agent = Agent::open().await;
    let text = |key: &str, words: &str| {
        let mut rule = rule("text", Some(words))[0].take();

        rule["key"] = key.into();

        rule
    };

    agent.prepare(json!([text("text-1", "The first.")]), false).await;

    let first = agent.send(&app, "PreToolUse", "one").await.json().to_string();

    agent.prepare(json!([text("text-1", "The first."), text("text-2", "The second.")]), false).await;

    let second = agent.send(&app, "PreToolUse", "two").await.json().to_string();

    agent.prepare(json!([text("text-1", "The third.")]), false).await;

    let third = agent.send(&app, "PreToolUse", "three").await.json().to_string();

    assert!(first.contains("The first."));
    assert!(second.contains("The second.") && !second.contains("The first."));
    assert!(third.contains("The third."));

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_text_stays_given_when_a_tool_ends_before_php_handled_it(app: Application) -> laravel::Result<()> {
    let agent = Agent::open().await;
    let text = |words: &str| {
        let mut rule = rule("text", Some(words))[0].take();

        // Two texts of one key, such as an instruction that was replaced and one that is gone.
        rule["key"] = "text-1".into();

        rule
    };

    agent.prepare(json!([text("The first."), text("The second.")]), false).await;

    let first = agent.send(&app, "PreToolUse", "one").await.json().to_string();

    agent.send(&app, "PostToolUse", "one-end").await.assert_ok();

    let second = agent.send(&app, "PreToolUse", "two").await.json().to_string();

    assert!(first.contains("The first.") && first.contains("The second."));
    assert!(!second.contains("The first.") && !second.contains("The second."));

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_hook_that_is_sent_again_takes_no_text_from_the_next_tool(app: Application) -> laravel::Result<()> {
    let agent = Agent::open().await;
    let text = |key: &str, words: &str| {
        let mut rule = rule("text", Some(words))[0].take();

        rule["key"] = key.into();

        rule
    };

    agent.prepare(json!([text("text-1", "The first.")]), false).await;

    let first = agent.send(&app, "PreToolUse", "one").await.json().to_string();

    agent.prepare(json!([text("text-1", "The first."), text("text-2", "The second.")]), false).await;

    let again = agent.send(&app, "PreToolUse", "one").await.json().to_string();
    let second = agent.send(&app, "PreToolUse", "two").await.json().to_string();

    assert_eq!(first, again);
    assert!(second.contains("The second.") && !second.contains("The first."));

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_refused_tool_brings_no_text_and_the_next_one_does(app: Application) -> laravel::Result<()> {
    let agent = Agent::open().await;
    let text = rule("text", Some("A message waits."))[0].take();
    let mut refusal = rule("deny", Some("Not in this folder."))[0].take();

    refusal["key"] = Value::Null;

    agent.prepare(json!([text.clone(), refusal]), false).await;

    let refused = agent.send(&app, "PreToolUse", "one").await.json().to_string();

    agent.handle().await;
    agent.prepare(json!([text]), false).await;

    let next = agent.send(&app, "PreToolUse", "two").await.json().to_string();

    assert!(refused.contains("Not in this folder.") && !refused.contains("A message waits."));
    assert!(next.contains("A message waits."));

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn texts_too_long_for_one_tool_come_with_the_next(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;
    let texts = ["a", "b", "c"].map(|letter| letter.repeat(3_000));
    let rules = texts.iter().map(|text| {
        let mut rule = rule("text", Some(text))[0].take();

        rule["key"] = text.chars().take(1).collect::<String>().into();

        rule
    });

    agent.prepare(rules.collect(), false).await;

    let first = agent.send(&app, "PreToolUse", "one").await.json().to_string();
    let second = agent.send(&app, "PreToolUse", "two").await.json().to_string();

    assert_eq!(texts.each_ref().map(|text| first.contains(text)), [true, true, false]);
    assert_eq!(texts.each_ref().map(|text| second.contains(text)), [false, false, true]);
    php.assert_nothing_sent();

    Ok(())
}

/// The rules for the shell of an agent that stays in its folder.
fn folder_rules() -> Value {
    let mut stays = rule("stays_in_folder", Some("Stay in <<folder>>, not <<paths>>."));

    stays[0]["condition"]["types"] = json!(["shell", "read", "write"]);
    stays[0]["reach"] = json!({
        "folder": "/work/app",
        "startFolder": "/work/app",
        "copiesFolder": "copies",
        "home": "/Users/ada",
        "openFolders": ["/tmp"],
        "namedFolders": ["/Users/ada/shared"],
        "readsOutside": false,
        "outputFolders": ["output"],
        "driverFolders": [".tool"],
    });

    let rules = [stays, shell_rule()].iter().flat_map(|rules| rules.as_array().cloned().unwrap()).collect::<Vec<_>>();

    json!(rules)
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_process_starts_unless_it_ends_programs_and_never_asks_php(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;
    let mut rules = rule("shell_line", None);

    rules[0]["condition"]["origin"] = json!("journal");
    rules[0]["condition"]["journalTools"] = json!(["processes_start"]);
    rules[0]["lineRefusals"] = json!({ "waits": null, "belongsInProcess": null, "endsPrograms": "Name each program." });

    agent.prepare(rules, false).await;

    let start = |key: &'static str, command: &'static str| {
        agent.send_tool(&app, "PreToolUse", key, "mcp__journal__processes_start", json!({ "command": command }))
    };

    assert_eq!(start("one", "go test ./...").await.assert_ok().json(), json!({ "exitCode": 0 }));

    php.assert_nothing_sent();

    agent.handle().await;

    let refused = start("two", "pkill node").await.assert_ok().json();

    assert_eq!(refused, json!({ "stderr": "Name each program.", "exitCode": 2 }));

    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_process_stays_in_the_folder_and_never_asks_php(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;
    let mut rules = folder_rules();

    rules[0]["condition"] = rules[1]["condition"].clone();
    rules[0]["condition"]["types"] = json!([]);
    rules[0]["condition"]["origin"] = json!("journal");
    rules[0]["condition"]["journalTools"] = json!(["processes_start"]);

    agent.prepare(json!([rules[0]]), false).await;

    let start = |key: &'static str, command: &'static str| {
        agent.send_tool(&app, "PreToolUse", key, "mcp__journal__processes_start", json!({ "command": command }))
    };

    assert_eq!(start("one", "npm test").await.assert_ok().json(), json!({ "exitCode": 0 }));

    agent.handle().await;

    let refused = start("two", "python -m pytest /Users/ada/other").await.assert_ok().json();
    let expected = "Stay in /work/app, not /Users/ada/other.";

    assert_eq!(refused, json!({ "stderr": expected, "exitCode": 2 }));
    php.assert_nothing_sent();

    Ok(())
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn a_loop_is_answered_here_and_keeps_an_id_as_a_whole(app: Application) -> laravel::Result<()> {
    let php = php_answers();
    let agent = Agent::open().await;

    agent.prepare(shell_rule(), false).await;

    let reply = agent.run(&app, "one", "for f in a b; do cat $f; done").await;
    let event = agent.waiting().await.remove(0);

    assert_ne!(reply["stdout"], "PHP");
    assert_eq!(event["segments"].as_array().unwrap().len(), 1);
    assert_eq!(event["segments"][0]["text"], "for f in a b; do cat $f; done");
    php.assert_nothing_sent();

    Ok(())
}
