//! Every kept command that is answered here gets the verdict PHP gives (Domain\Core\Agents\Tests\ShellLines).

#![allow(clippy::unwrap_used, clippy::indexing_slicing)]

use std::collections::{BTreeMap, HashMap};
use std::fs;

use hooks::shell_line::{LineAnswer, Running, answer_to};
use serde_json::Value;
use shell::LearnedShapes;

const COMMANDS: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Engine/Fixtures/ShellCorpus/cases.jsonl");
const VERDICTS: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Fixtures/ToolCards/lines.json");

/// An agent of Claude Code that may do everything.
const RUNNING: Running = Running { takes_rewritten_lines: true, is_unrestricted: true };

#[test]
fn a_kept_command_that_is_answered_here_gets_the_verdict_of_php() {
    let verdicts: HashMap<String, String> = serde_json::from_str(&fs::read_to_string(VERDICTS).unwrap()).unwrap();
    let mut counts = BTreeMap::new();
    let mut differences = Vec::new();

    for case in fs::read_to_string(COMMANDS).unwrap().lines() {
        let case: Value = serde_json::from_str(case).unwrap();
        let command = case["source"].as_str().unwrap();
        let wanted = verdicts[case["id"].as_str().unwrap()].as_str();
        let found = verdict_on(command);

        *counts.entry((wanted.to_owned(), found.unwrap_or("left to PHP"))).or_insert(0) += 1;

        if found.is_some_and(|found| found != wanted) {
            differences.push(format!("{wanted}, not {}: {command}", found.unwrap_or_default()));
        }
    }

    println!("what PHP says, what is said here, how often: {counts:#?}");

    assert!(differences.is_empty(), "{} differ:\n{}", differences.len(), differences.join("\n"));
}

fn verdict_on(command: &str) -> Option<&'static str> {
    Some(match answer_to(command, &LearnedShapes::default(), RUNNING)? {
        LineAnswer::Refused => "refused",
        LineAnswer::Runs(line) if line.is_read_only => "reads",
        LineAnswer::Runs(_) => "runs",
    })
}
