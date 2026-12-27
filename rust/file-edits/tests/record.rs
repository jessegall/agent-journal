//! The report of changed files, as it comes in and as PHP gets it.

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

use laravel::Application;
use laravel::http::client::{self, Request};
use laravel::testing::prelude::*;
use serde_json::Value;

/// The whole program, with nothing of the machine it runs on.
fn create() -> Application {
    file_edits::configure().for_testing(env!("CARGO_MANIFEST_DIR")).create()
}

/// A report of one file that had these texts.
fn report(before: &str, after: &str) -> Value {
    json!({
        "folder": "/project",
        "call": "tool-1",
        "files": [{ "path": "src/a.txt", "type": "update", "before": before, "after": after }],
    })
}

/// The report PHP gets with the request; none for the question whether it knows the key.
fn passed_on(request: &Request) -> Option<Value> {
    serde_json::from_slice(request.body()).ok()
}

#[laravel::test(app = create)]
async fn php_gets_the_lines_with_the_key_of_the_report(app: Application) {
    let php = client::fake().with("*", 204);

    app.post("/file-edits").header("Authorization", "Bearer key").json(report("a\n", "b\n")).await.assert_no_content();

    php.assert_sent(|request| {
        request.url().ends_with("/file-changes")
            && request.has_header("Authorization", "Bearer key")
            && passed_on(request)
                == Some(json!({
                    "folder": "/project",
                    "call": "tool-1",
                    "changes": [{
                        "path": "src/a.txt", "type": "update", "added": 1, "removed": 1,
                        "entries": [{ "type": "del", "text": "a" }, { "type": "add", "text": "b" }],
                    }],
                }))
    });
}

#[laravel::test(app = create)]
async fn a_refusal_of_php_reaches_whoever_sent_the_report(app: Application) {
    let _php = client::fake().with("*", 403);

    app.post("/file-edits").header("Authorization", "Bearer key").json(report("a\n", "b\n")).await.assert_status(403);
}

#[laravel::test(app = create)]
async fn a_key_php_does_not_know_is_refused_before_its_report_is_read(app: Application) {
    let _php = client::fake().with("*", 401);

    app.post("/file-edits").header("Authorization", "Bearer key").json(json!("no report")).await.assert_status(401);
}

#[laravel::test(app = create)]
async fn a_report_without_a_key_is_refused_and_not_passed_on(app: Application) {
    let php = client::fake().with("*", 204);

    app.post("/file-edits").json(report("a\n", "b\n")).await.assert_status(401);

    php.assert_nothing_sent();
}

#[laravel::test(app = create)]
async fn the_id_of_a_report_goes_along_so_php_records_it_once(app: Application) {
    let php = client::fake().with("*", 204);
    let mut body = report("a\n", "b\n");
    body["id"] = json!("5f");

    app.post("/file-edits").header("Authorization", "Bearer key").json(body).await.assert_no_content();

    php.assert_sent(|request| passed_on(request).is_some_and(|report| report["id"] == "5f"));
}

#[laravel::test(app = create)]
async fn a_report_of_too_many_files_is_refused_and_not_passed_on(app: Application) {
    let php = client::fake().with("*", 204);
    let file = json!({ "path": "a.txt", "type": "update", "before": "a\n", "after": "b\n" });
    let body = json!({ "folder": "/project", "files": vec![file; 33] });

    app.post("/file-edits").header("Authorization", "Bearer key").json(body).await.assert_status(422);

    php.assert_not_sent(|request| passed_on(request).is_some());
}

#[laravel::test(app = create)]
async fn a_report_that_cannot_be_read_is_refused_and_not_passed_on(app: Application) {
    let php = client::fake().with("*", 204);

    let body = json!({ "folder": "/project" });

    app.post("/file-edits").header("Authorization", "Bearer key").json(body).await.assert_status(422);

    php.assert_not_sent(|request| passed_on(request).is_some());
}
