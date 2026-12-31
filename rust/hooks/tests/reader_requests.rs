//! The commands an agent that only reads may run, on a user's machine and in its own container. PHP reads the same
//! table (Domain\Profiles\Tests\States\ProfileRootStateTest).

#![allow(clippy::unwrap_used)]

use std::fs;

use hooks::changes::{Changes, RunsOn};
use serde_json::Value;
use shell::{Dialect, LearnedShapes, Rules, ShellLine};

const RULES: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../resources/shell/classification-rules.json");
const COMMANDS: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Fixtures/ToolCards/reader-requests.json");

fn is_refused(rules: &Rules, command: &str, runs_on: RunsOn) -> bool {
    let line = ShellLine::read(command, Dialect::Bash);
    let learned = LearnedShapes::default();
    let does = learned.complete(&line, rules.classify(&line));

    Changes::of(rules, &line, &does, &learned, runs_on) == Changes::Some
}

#[test]
fn a_reader_is_refused_what_the_table_says() {
    let rules = Rules::from_json(&fs::read_to_string(RULES).unwrap()).unwrap();
    let kept: Vec<Value> = serde_json::from_str(&fs::read_to_string(COMMANDS).unwrap()).unwrap();

    let differences: Vec<_> = kept
        .iter()
        .filter_map(|row| {
            let command = row["command"].as_str().unwrap();
            let found = (is_refused(&rules, command, RunsOn::Machine), is_refused(&rules, command, RunsOn::Container));
            let expected = (row["refusedOnMachine"] == true, row["refusedInContainer"] == true);

            (found != expected).then(|| format!("{command}\n  expected {expected:?}, found {found:?}"))
        })
        .collect();

    assert!(differences.is_empty(), "{} differ:\n{}", differences.len(), differences.join("\n"));
}
