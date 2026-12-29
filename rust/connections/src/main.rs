//! The program that holds the connections of the machines.

use std::process::ExitCode;

fn main() -> ExitCode {
    connections::serve().run()
}
