//! The program that holds the connections of the machines.

use std::process::ExitCode;

#[path = "../../sources.rs"]
mod sources;

fn main() -> ExitCode {
    if sources::told() {
        return ExitCode::SUCCESS;
    }

    connections::serve().run()
}
