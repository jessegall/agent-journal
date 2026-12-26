//! What the framework does by itself, as the program counts on it: a new version of it has to keep each of these.

#![allow(clippy::unwrap_used)]

mod common;

use std::time::Duration;

use laravel::testing::prelude::*;
use laravel::{Application, crypt};

/// How long the program may let a hook wait: longer than the framework gives a handler by itself.
const LONG_WAIT: Duration = Duration::from_secs(50);

/// How many hooks wait at once in the trial.
const WAITING: usize = 200;

/// The key PHP encrypted the text below with, and the text: `encryptString` of Laravel for PHP, with AES-256-CBC.
const KEY_OF_PHP: &str = "base64:a2tra2tra2tra2tra2tra2tra2tra2tra2tra2tra2s=";
const ENCRYPTED_BY_PHP: &str = "eyJpdiI6IjlLNTBxMEZ2TmtrTWVwZTNDck1WaFE9PSIsInZhbHVlIjoid0pyeW1TWWhsa3lZOTNhUE1yamMxQkEwM3VpQmkvd2\
    41Q1JVS0ppbHRTMD0iLCJtYWMiOiJhODY5YjY5Zjg0ZDAxYmY3NDAwODZlZjQ0NGE3YWMxYjRmYmE4NjM0YzM1OTM4ZTc2ZjA0YmU3YWYyZWY1YWY2\
    IiwidGFnIjoiIn0=";

/// The program with one more address, which answers only after the long wait.
fn with_slow_address() -> Application {
    hooks::configure()
        .with_routing(|routing, _| {
            routing.routes(|route: &mut Router| {
                route.get("/slow", slow);
            });
        })
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .create()
}

/// The program with the key of PHP.
fn with_key_of_php() -> Application {
    hooks::configure().for_testing(env!("CARGO_MANIFEST_DIR")).with_env("APP_KEY", KEY_OF_PHP).create()
}

/// The program as it runs in a journal, where the framework looks at the name in the address.
fn in_production() -> Application {
    hooks::configure()
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .with_envs([("APP_ENV", "production"), ("APP_URL", "http://hooks")])
        .create()
}

/// Answers after the long wait.
async fn slow() -> &'static str {
    tokio::time::sleep(LONG_WAIT).await;

    "done"
}

#[laravel::test(app = common::create)]
async fn it_says_that_it_runs(app: Application) {
    app.get("/up").await.assert_ok();
}

#[laravel::test(app = common::create)]
async fn a_hook_of_eight_megabytes_is_read(app: Application) {
    let printed = "a".repeat(7 * 1024 * 1024);

    app.post("/read").json(json!({ "command": printed })).await.assert_ok();
}

#[laravel::test(app = common::create)]
async fn a_larger_hook_is_refused(app: Application) {
    let printed = "a".repeat(9 * 1024 * 1024);

    app.post("/read").json(json!({ "command": printed })).await.assert_status(413);
}

#[laravel::test(app = in_production)]
async fn it_answers_at_any_name_the_journal_has(app: Application) {
    app.post("/read").header("host", "journal.example.org").json(json!({ "command": "true" })).await.assert_ok();
}

#[laravel::test(app = with_slow_address)]
async fn many_hooks_wait_at_once_and_none_is_ended(app: Application) {
    tokio::time::pause();

    let waits = (0..WAITING).map(|_| async {
        app.get("/slow").await.assert_ok().assert_see("done");
    });

    futures_util::future::join_all(waits).await;
}

#[laravel::test(app = with_key_of_php)]
fn a_text_that_php_encrypted_can_be_read(_app: Application) {
    assert_eq!(crypt::decrypt_string(ENCRYPTED_BY_PHP).unwrap(), "a token of an agent");
}
