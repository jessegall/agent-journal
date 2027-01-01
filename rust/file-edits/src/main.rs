//! The program that works out which lines of a file an agent changed.

use std::process::ExitCode;

#[path = "../../sources.rs"]
mod sources;

fn main() -> ExitCode {
    if sources::told() {
        return ExitCode::SUCCESS;
    }

    file_edits::configure().run()
}
