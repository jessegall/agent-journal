//! Every kept command that is answered here gets the verdict PHP gives (Domain\Core\Agents\Tests\ShellLines).

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

mod common;

use std::collections::{BTreeMap, HashMap};
use std::fs;
use std::sync::Arc;
use std::sync::atomic::{AtomicUsize, Ordering};

use futures_util::future::join_all;
use hooks::databases::SHELL;
use hooks::shell_line::{LineFault, Running, answer_to, learned_shapes};
use laravel::{Application, db};
use serde_json::Value;
use shell::LearnedShapes;

const COMMANDS: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Engine/Fixtures/ShellCorpus/cases.jsonl");
const VERDICTS: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Fixtures/ToolCards/lines.json");

/// An agent of Claude Code that may do everything.
const RUNNING: Running<'_> = Running { takes_rewritten_lines: true, is_unrestricted: true, follows_in: None };

#[test]
fn a_kept_command_that_is_answered_here_gets_the_verdict_of_php() {
    let verdicts: HashMap<String, String> = serde_json::from_str(&fs::read_to_string(VERDICTS).unwrap()).unwrap();
    let mut counts = BTreeMap::new();
    let mut differences = Vec::new();

    let kept = fs::read_to_string(COMMANDS).unwrap();
    let kept: HashMap<String, String> = kept
        .lines()
        .map(|case| serde_json::from_str::<Value>(case).unwrap())
        .map(|case| (case["id"].as_str().unwrap().to_owned(), case["source"].as_str().unwrap().to_owned()))
        .collect();

    for (name, wanted) in &verdicts {
        // A line that was written for this stands under itself.
        let command = kept.get(name).unwrap_or(name);
        let found = verdict_on(command);

        *counts.entry((wanted.to_owned(), found.unwrap_or("left to PHP"))).or_insert(0) += 1;

        if found.is_some_and(|found| found != wanted.as_str()) {
            differences.push(format!("{wanted}, not {}: {command}", found.unwrap_or_default()));
        }
    }

    println!("what PHP says, what is said here, how often: {counts:#?}");

    assert!(differences.is_empty(), "{} differ:\n{}", differences.len(), differences.join("\n"));
}

#[ignore = "needs a Postgres"]
#[laravel::test(app = common::at_postgres)]
async fn twenty_callers_of_an_empty_cache_send_one_select(_app: Application) -> laravel::Result<()> {
    let queries = Arc::new(AtomicUsize::new(0));
    let count = Arc::clone(&queries);

    db::listen(move |query| {
        if query.connection == SHELL && query.sql.contains("FROM shell_dynamic_learned_classifications") {
            count.fetch_add(1, Ordering::Relaxed);
        }
    });

    let reads = join_all((0..20).map(|_| learned_shapes())).await;
    let mut reads = reads.into_iter();
    let first = reads.next().unwrap()?;

    for read in reads {
        assert!(Arc::ptr_eq(&first, &read?));
    }

    assert_eq!(queries.load(Ordering::Relaxed), 1);

    Ok(())
}

fn verdict_on(command: &str) -> Option<&'static str> {
    let answer = answer_to(command, &LearnedShapes::default(), RUNNING)?;

    Some(match answer.fault {
        Some(LineFault::Waits) => "waits",
        Some(LineFault::BelongsInProcess) => "belongs_in_process",
        Some(LineFault::EndsPrograms) => "ends_programs",
        Some(LineFault::ReadsEnvironment) => "reads_environment",
        None if answer.running.is_read_only => "reads",
        None => "runs",
    })
}
