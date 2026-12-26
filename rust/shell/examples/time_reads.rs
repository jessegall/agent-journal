//! Prints how long it takes to read every kept command and to say what it does.

use std::error::Error;
use std::fs;
use std::hint::black_box;
use std::time::Instant;

use serde_json::Value;
use shell::{Dialect, Rules, ShellLine};

const CASES: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/../../tests/Engine/Fixtures/ShellCorpus/cases.jsonl");
const RULES: &str = include_str!("../../../resources/shell/classification-rules.json");

fn main() -> Result<(), Box<dyn Error>> {
    let cases: Vec<Value> = fs::read_to_string(CASES)?.lines().map(serde_json::from_str).collect::<Result<_, _>>()?;
    let lines: Vec<&str> = cases.iter().filter_map(|case| case.get("source")?.as_str()).collect();
    let start = Instant::now();
    let rules = Rules::from_json(RULES)?;
    println!("rust loads the rules in {:.1} ms", start.elapsed().as_secs_f64() * 1000.0);

    for _ in 0..3 {
        let start = Instant::now();

        for line in &lines {
            black_box(rules.classify(&ShellLine::read(line, Dialect::Bash)));
        }

        println!(
            "rust reads and recognises {} commands in {:.1} ms",
            lines.len(),
            start.elapsed().as_secs_f64() * 1000.0
        );
    }

    Ok(())
}
