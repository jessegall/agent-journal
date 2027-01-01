//! The program that answers the hooks around the tools of an agent.

use std::process::ExitCode;

#[path = "../../sources.rs"]
mod sources;

fn main() -> ExitCode {
    if sources::told() {
        return ExitCode::SUCCESS;
    }

    hooks::configure().run()
}
