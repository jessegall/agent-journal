//! Every kept command reads as it was written down once: how far it could be read, and where its commands stand.

#![allow(clippy::indexing_slicing, reason = "a part that a JSON value does not have reads as null")]

use std::error::Error;
use std::fs;

use serde_json::Value;
use shell::{Dialect, Outcome, ShellLine};

const CASES: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Engine/Fixtures/ShellCorpus/cases.jsonl");

#[test]
fn every_kept_command_reads_with_its_outcome_and_its_commands() -> Result<(), Box<dyn Error>> {
    let cases = fs::read_to_string(CASES)?;
    let mut differences = Vec::new();
    let mut count = 0;

    for case in cases.lines() {
        let case: Value = serde_json::from_str(case)?;
        let source = case["source"].as_str().ok_or("a case without a source")?;
        let read = ShellLine::read(source, dialect_of(&case));
        let found =
            (outcome_of(read.outcome), if read.outcome == Outcome::Complete { spans_of(&read) } else { vec![] });
        let wanted = wanted_of(&case["expected"]);

        if found != wanted {
            differences.push(format!("{}\n  wanted {wanted:?}\n  found  {found:?}\n  {source:?}", case["id"]));
        }

        count += 1;
    }

    assert!(count > 1_500, "only {count} kept commands were found");
    assert!(differences.is_empty(), "{} of {count} differ:\n{}", differences.len(), differences.join("\n"));

    Ok(())
}

/// The shell a case is written for.
fn dialect_of(case: &Value) -> Dialect {
    match case["dialect"].as_str() {
        Some("zsh") => Dialect::Zsh,
        Some("sh") => Dialect::Sh,
        _ => Dialect::Bash,
    }
}

/// The word the cases use for an outcome.
fn outcome_of(outcome: Outcome) -> &'static str {
    match outcome {
        Outcome::Complete => "complete",
        Outcome::Unsupported => "unsupported",
        Outcome::Invalid => "invalid",
        Outcome::LimitExceeded => "limit_exceeded",
    }
}

/// Where the commands of a line stand, sorted.
fn spans_of(line: &ShellLine<'_>) -> Vec<(u64, u64)> {
    let mut spans: Vec<_> =
        line.segments.iter().map(|segment| (segment.span.start as u64, segment.span.end as u64)).collect();
    spans.sort_unstable();

    spans
}

/// The outcome of a case, and where its commands stand when it is read whole.
fn wanted_of(expected: &Value) -> (&str, Vec<(u64, u64)>) {
    let outcome = expected["outcome"].as_str().unwrap_or_default();

    if outcome != "complete" {
        return (outcome, vec![]);
    }

    let segments = expected["segments"].as_array().map(Vec::as_slice).unwrap_or_default();
    let mut spans: Vec<_> = segments
        .iter()
        .map(|segment| (segment["start"].as_u64().unwrap_or_default(), segment["end"].as_u64().unwrap_or_default()))
        .collect();
    spans.sort_unstable();

    (outcome, spans)
}
