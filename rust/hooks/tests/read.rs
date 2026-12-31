//! The questions how a command is read, and how it runs in the wrapper.

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

mod common;

use laravel::testing::prelude::*;
use serde_json::Value;

/// How the program reads the command.
async fn read(app: &Application, command: &str) -> Value {
    app.post("/read").json(json!({ "command": command })).await.assert_ok().json()
}

/// A word that stands for its own text at these places.
fn word(text: &str, start: usize, end: usize) -> Value {
    let span = json!({ "start": start, "end": end });

    json!({ "span": span, "values": [{ "type": "literal", "span": span, "values": [], "text": text }] })
}

#[laravel::test(app = common::create)]
async fn a_command_gives_its_parts_and_what_each_of_them_does(app: Application) {
    let line = read(&app, "cat app.log && npm test").await;

    assert_eq!(line["outcome"], "complete");
    assert_eq!(
        line["segments"][0],
        json!({
            "span": { "start": 0, "end": 11 },
            "assignments": [],
            "program": word("cat", 0, 3),
            "arguments": [word("app.log", 4, 11)],
            "redirects": [],
            "join": "and",
            "shape": "cat <path>",
            "behind": { "start": 0, "isInContainer": false },
            "does": { "actions": ["read"], "unresolved": [], "tools": [], "isReadOnly": true },
        }),
    );
    assert_eq!(line["segments"][1]["does"]["actions"], json!(["read", "verification"]));
    assert_eq!(line["isReadOnly"], false);
    assert_eq!(line["isKnown"], true);
    assert_eq!(line["isSingleCommand"], false);
}

#[laravel::test(app = common::create)]
async fn a_quoted_word_keeps_what_is_only_known_once_it_runs(app: Application) {
    let line = read(&app, "npm test \"$FILE a\"").await;
    let quoted = &line["segments"][0]["arguments"][1]["values"][0];

    assert_eq!(quoted["type"], "double_quoted");
    assert_eq!(quoted["values"][0]["type"], "parameter");
    assert_eq!(quoted["values"][1]["text"], " a");
}

#[laravel::test(app = common::create)]
async fn a_redirect_and_the_text_in_the_line_come_along(app: Application) {
    let line = read(&app, "sh -s 2>> out.txt <<'END'\nls\nEND\n").await;
    let redirects = &line["segments"][0]["redirects"];

    assert_eq!(redirects[0]["type"], ">>");
    assert_eq!(redirects[0]["descriptor"], 2);
    assert_eq!(redirects[0]["target"], word("out.txt", 10, 17));
    assert_eq!(redirects[1]["hereDocument"]["delimiter"], "END");
    assert_eq!(redirects[1]["hereDocument"]["isQuoted"], true);
    assert_eq!(redirects[1]["hereDocument"]["body"], json!({ "start": 26, "end": 29 }));
}

#[laravel::test(app = common::create)]
async fn a_command_behind_a_wrapper_is_named_with_where_it_runs(app: Application) {
    let line = read(&app, "docker compose exec app pytest -q").await;

    assert_eq!(line["segments"][0]["behind"], json!({ "start": 4, "isInContainer": true }));
}

#[laravel::test(app = common::create)]
async fn what_agents_said_answers_for_a_command_the_rules_do_not_know(app: Application) {
    let unknown = read(&app, "shipit now").await;
    let learned = json!({ "command": "shipit now", "learned": { "shipit now": ["network", "write"] } });
    let known = app.post("/read").json(learned).await.json();

    assert_eq!(unknown["isKnown"], false);
    assert_eq!(unknown["segments"][0]["does"]["unresolved"], json!(["unknown_program"]));
    assert_eq!(known["isKnown"], true);
    assert_eq!(known["actions"], json!(["write", "network"]));
}

#[laravel::test(app = common::create)]
async fn a_line_says_whether_it_changes_a_file_that_stays(app: Application) {
    let changing = [
        "rm app/a.php",
        "echo x > notes.txt",
        "git checkout main",
        "npm install",
        "sed -i s/a/b/ app/a.php",
        "cp \"$TMPDIR/a\" app/a.php",
        "rm \"$TMPDIR/a\" app/a.php",
        "rm \"$TMPDIR/../a\"",
        "echo x > \"$OUT\"",
        "for f in app/*; do rm \"$f\"; done",
        "{ echo x; } > notes.txt",
        "case a in a) rm app/a.php;; esac",
        "git ls-files | xargs rm",
    ];
    let reading = [
        "git log --oneline | head",
        "git show HEAD:a.php > \"$TMPDIR/a.php\"",
        "mkdir -p \"$TMPDIR/out\" && cp app/a.php \"$TMPDIR/out\"",
        "cd \"$TMPDIR\" && echo x > a",
        "D=$TMPDIR/out; echo x >> $D/a",
        "echo x > \"$TMPDIR/a\" 2>&1",
        "echo x > /Users/ada/.local/share/journal/tmp/one/a",
        "for f in a b; do cat $f; done > \"$TMPDIR/all\"",
        "ls app 2> /dev/null",
        "python3 -c 'print(1)'",
        "docker exec web php artisan about",
        "curl -s https://example.com",
        "mktemp -d",
    ];

    for command in changing {
        assert_eq!(read(&app, command).await["changesFiles"], true, "{command}");
    }

    for command in reading {
        assert_eq!(read(&app, command).await["changesFiles"], false, "{command}");
    }

    let shared = read(&app, "echo x > /tmp/a 2>&1").await;

    assert_eq!((&shared["changesFiles"], &shared["changesFilesInContainer"]), (&json!(true), &json!(false)));
}

#[laravel::test(app = common::create)]
async fn a_secret_the_wrapper_cannot_fill_in_is_named(app: Application) {
    let filled = read(&app, "curl -H '[[secret:01mas6hj1tkfzgyx9xsr7sj6nc]]' example.com").await;
    let unfilled = read(&app, "for i in 1; do curl '[[secret:01mas6hj1tkfzgyx9xsr7sj6nc]]'; done").await;

    assert_eq!((&filled["hasTokens"], &filled["unfilledTokens"]), (&json!(true), &json!([])));
    assert_eq!(unfilled["hasTokens"], true);
    assert_eq!(unfilled["unfilledTokens"].as_array().unwrap().len(), 1);
}

#[laravel::test(app = common::create)]
async fn a_command_that_is_no_shell_gives_no_parts(app: Application) {
    let line = read(&app, "echo 'open").await;

    assert_eq!(line["outcome"], "invalid");
    assert_eq!(line["segments"], json!([]));
}

#[laravel::test(app = common::create)]
async fn a_command_is_read_as_it_was_written(app: Application) {
    let line = read(&app, "echo ' a ' ").await;

    assert_eq!(line["segments"][0]["arguments"][0]["values"][0]["text"], " a ");
    assert_eq!(line["segments"][0]["span"]["end"], 10);
    assert_eq!(line["isSingleCommand"], true);
}

#[laravel::test(app = common::create)]
async fn an_empty_text_is_no_program_with_a_shape(app: Application) {
    let line = read(&app, "'' a").await;

    assert_eq!(line["segments"][0]["shape"], json!(null));
}

#[laravel::test(app = common::create)]
async fn a_question_without_a_command_is_refused(app: Application) {
    app.post("/read").json(json!({ "line": "true" })).await.assert_status(422);
    app.post("/wrap").json(json!({ "command": "true" })).await.assert_status(422);
}

#[laravel::test(app = common::create)]
async fn a_wrapped_command_names_the_id_of_each_part(app: Application) {
    let question = json!({ "command": "cat a | sort", "fillsSecrets": true, "marksLine": false });
    let wrapped = app.post("/wrap").json(question).await.assert_ok().json();
    let source = wrapped["source"].as_str().unwrap();
    let segments = wrapped["segments"].as_array().unwrap();

    assert_eq!(segments.iter().map(|segment| &segment["text"]).collect::<Vec<_>>(), ["cat a", "sort"]);
    assert!(segments.iter().all(|segment| source.contains(segment["id"].as_str().unwrap())));
}

#[laravel::test(app = common::create)]
async fn a_command_that_is_no_shell_runs_as_it_is(app: Application) {
    let question = json!({ "command": "echo 'open", "fillsSecrets": true, "marksLine": false });
    let wrapped = app.post("/wrap").json(question).await.assert_ok().json();

    assert_eq!(wrapped, json!({ "source": "echo 'open", "segments": [] }));
}
