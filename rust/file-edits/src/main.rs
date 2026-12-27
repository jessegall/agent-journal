//! The program that works out which lines of a file an agent changed.

use std::process::ExitCode;

fn main() -> ExitCode {
    file_edits::configure().run()
}
