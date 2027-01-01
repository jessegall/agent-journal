//! Writes the time the program was built into it: a clock that stands before it is wrong.

use std::time::{SystemTime, UNIX_EPOCH};

#[path = "../sources_build.rs"]
mod sources_build;

fn main() -> Result<(), Box<dyn std::error::Error>> {
    println!("cargo:rerun-if-env-changed=SOURCE_DATE_EPOCH");

    let given = std::env::var("SOURCE_DATE_EPOCH").ok().and_then(|seconds| seconds.parse::<u64>().ok());
    let built =
        given.unwrap_or_else(|| SystemTime::now().duration_since(UNIX_EPOCH).map_or(0, |since| since.as_secs()));

    println!("cargo:rustc-env=JOURNAL_MACHINE_BUILT_AT={built}");

    sources_build::main()
}
