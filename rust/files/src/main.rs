//! The program `journal-files`: it reads one project for the journal, over a socket.
//!
//! `journal-files <folder of the project> <socket> [private name...]`

use std::fs::{self, Permissions};
use std::io;
use std::os::unix::fs::PermissionsExt as _;
use std::os::unix::net::UnixListener;
use std::path::Path;
use std::process::ExitCode;
use std::sync::Arc;
use std::time::Duration;

use files::{ANSWER_LIMIT, PARSE_ARGUMENT, Project, parse_names, serve, within};

#[path = "../../sources.rs"]
mod sources;

/// After how long without a question the program ends.
const QUIET: Duration = Duration::from_secs(15 * 60);

fn main() -> ExitCode {
    if sources::told() {
        return ExitCode::SUCCESS;
    }

    let mut arguments = std::env::args().skip(1).peekable();

    if arguments.peek().is_some_and(|first| first == PARSE_ARGUMENT) {
        return parse_names();
    }

    let (Some(folder), Some(socket)) = (arguments.next(), arguments.next()) else { return ExitCode::from(2) };

    match run(Path::new(&folder), Path::new(&socket), arguments.collect()) {
        Ok(()) => ExitCode::SUCCESS,
        Err(failure) => {
            eprintln!("journal-files: {failure}");

            ExitCode::FAILURE
        }
    }
}

fn run(folder: &Path, socket: &Path, private_names: Vec<String>) -> io::Result<()> {
    let root = folder.to_owned();
    let project = within(ANSWER_LIMIT, move || Project::open(&root, private_names))?
        .map(Arc::new)
        .map_err(|refusal| io::Error::other(format!("the project cannot be opened: {refusal:?}")))?;

    // One of an earlier start answers nobody any more.
    fs::remove_file(socket).ok();

    let listener = UnixListener::bind(socket)?;

    // The journal asks as another user; only it has the folder of the socket.
    fs::set_permissions(socket, Permissions::from_mode(0o666))?;

    let served = serve(&listener, &project, QUIET);

    fs::remove_file(socket).ok();

    served
}
