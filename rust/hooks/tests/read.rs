//! The question how a command is read.

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

mod common;

use laravel::testing::prelude::*;

#[laravel::test(app = common::create)]
async fn a_command_gives_its_parts_and_what_each_of_them_does(app: Application) {
    let response = app.post("/read").json(json!({ "command": "cat app.log && npm test -- \"$FILE\"" })).await;

    response.assert_ok();

    let answer = response.json();
    assert_eq!(answer["outcome"], "complete");
    assert_eq!(
        answer["segments"][0],
        json!({
            "start": 0,
            "end": 11,
            "program": "cat",
            "arguments": ["app.log"],
            "dynamicArguments": [],
            "join": "and",
            "shape": "cat <path>",
            "does": { "actions": ["read"], "unresolved": [], "tools": [], "isReadOnly": true },
        }),
    );
    assert_eq!(answer["segments"][1]["program"], "npm");
    assert_eq!(answer["segments"][1]["arguments"], json!(["test", "--", "\"$FILE\""]));
    assert_eq!(answer["segments"][1]["dynamicArguments"], json!([2]));
    assert_eq!(answer["segments"][1]["does"]["actions"], json!(["read", "verification"]));
    assert_eq!(answer["isReadOnly"], false);
}

#[laravel::test(app = common::create)]
async fn what_agents_said_answers_for_a_command_the_rules_do_not_know(app: Application) {
    let unknown = app.post("/read").json(json!({ "command": "shipit now" })).await;
    let learned = json!({ "command": "shipit now", "learned": { "shipit now": ["network", "write"] } });
    let known = app.post("/read").json(learned).await;

    assert_eq!(unknown.json()["isKnown"], false);
    assert_eq!(unknown.json()["segments"][0]["does"]["unresolved"], json!(["unknown_program"]));
    assert_eq!(known.json()["isKnown"], true);
    assert_eq!(known.json()["actions"], json!(["write", "network"]));
}

#[laravel::test(app = common::create)]
async fn the_wrapped_command_holds_a_number_for_each_of_its_parts(app: Application) {
    let response = app.post("/read").json(json!({ "command": "cat a | sort" })).await;
    let answer = response.json();
    let wrapped = answer["wrapped"].as_str().unwrap();

    assert!(wrapped.contains("<1>") && wrapped.contains("<2>"));
    assert!(!wrapped.contains("<3>"));
}

#[laravel::test(app = common::create)]
async fn a_command_that_is_no_shell_gives_no_parts_and_runs_as_it_is(app: Application) {
    let response = app.post("/read").json(json!({ "command": "echo 'open" })).await;

    response.assert_ok();

    let answer = response.json();
    assert_eq!(answer["outcome"], "invalid");
    assert_eq!(answer["segments"], json!([]));
    assert_eq!(answer["wrapped"], "echo 'open");
}

#[laravel::test(app = common::create)]
async fn a_command_is_read_as_it_was_written(app: Application) {
    let response = app.post("/read").json(json!({ "command": "echo ' a ' " })).await;

    assert_eq!(response.json()["segments"][0]["arguments"], json!([" a "]));
    assert_eq!(response.json()["segments"][0]["end"], 10);
}

#[laravel::test(app = common::create)]
async fn a_question_without_a_command_is_refused(app: Application) {
    app.post("/read").json(json!({ "line": "true" })).await.assert_status(422);
}

#[laravel::test(app = common::create)]
async fn an_empty_text_is_no_program(app: Application) {
    let response = app.post("/read").json(json!({ "command": "'' a" })).await;

    assert_eq!(response.json()["segments"][0]["program"], json!(null));
    assert_eq!(response.json()["segments"][0]["shape"], json!(null));
}
