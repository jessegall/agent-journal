//! The program that answers the hooks around the tools of an agent.

use std::process::ExitCode;

fn main() -> ExitCode {
    hooks::configure().run()
}
