//! The grammar in a program of its own. It is C code over files nobody vouches for, so it runs in a child of this
//! program: when it crashes or hangs, only the one lookup ends.

use std::io::{self, Read, Write};
use std::path::PathBuf;
use std::process::{Child, ChildStdin, ChildStdout, Command, ExitCode, Stdio};
use std::time::{Duration, Instant};

use rustix::event::{PollFd, PollFlags, Timespec, poll};
use rustix::io::Errno;
use rustix::process::{Resource, Rlimit, setrlimit};

use crate::symbols::{self, Names, SOURCE_BYTES_MOST};

/// The argument that starts this program as the child that parses.
pub const PARSE_ARGUMENT: &str = "--parse-names";

/// How long the child may take over one file.
pub const PARSE_WAIT: Duration = Duration::from_secs(1);

/// The most memory and processor time of the child.
const MEMORY_MOST: u64 = 256 * 1024 * 1024;
const PROCESSOR_SECONDS_MOST: u64 = 60;

/// The most bytes of the names of one file.
const ANSWER_BYTES_MOST: usize = 2 * 1024 * 1024;

/// What is started to parse, and how long it may take over one file.
#[derive(Clone, Debug)]
pub struct ParserProgram {
    /// The program.
    pub program: PathBuf,
    /// What it is started with.
    pub arguments: Vec<String>,
    /// How long it may take over one file.
    pub wait: Duration,
}

impl ParserProgram {
    /// This program itself, started to parse; none when it cannot tell where it is.
    pub(crate) fn own() -> Option<Self> {
        let program = std::env::current_exe().ok()?;

        Some(Self { program, arguments: vec![PARSE_ARGUMENT.to_owned()], wait: PARSE_WAIT })
    }
}

/// One running child.
pub(crate) struct Parser {
    child: Child,
    input: ChildStdin,
    output: ChildStdout,
    wait: Duration,
}

impl Parser {
    pub(crate) fn start(with: &ParserProgram) -> Option<Self> {
        let mut child = Command::new(&with.program)
            .args(&with.arguments)
            .env_clear()
            .stdin(Stdio::piped())
            .stdout(Stdio::piped())
            .stderr(Stdio::null())
            .spawn()
            .ok()?;

        match (child.stdin.take(), child.stdout.take()) {
            (Some(input), Some(output)) => Some(Self { child, input, output, wait: with.wait }),
            _ => {
                child.kill().ok();
                child.wait().ok();

                None
            }
        }
    }

    /// The names of this source; none when the child ended, took too long or said something else.
    pub(crate) fn names(&mut self, path: &str, source: &str) -> Option<Names> {
        if source.len() > SOURCE_BYTES_MOST {
            return Some(Names { is_partial: true, ..Names::default() });
        }

        send(&mut self.input, path.as_bytes()).ok()?;
        send(&mut self.input, source.as_bytes()).ok()?;

        let end = Instant::now() + self.wait;
        let mut length = [0_u8; 4];

        self.fill(&mut length, end)?;

        let length = usize::try_from(u32::from_le_bytes(length)).ok().filter(|length| *length <= ANSWER_BYTES_MOST)?;
        let mut answer = vec![0_u8; length];

        self.fill(&mut answer, end)?;

        serde_json::from_slice(&answer).ok()
    }

    /// Reads until this is full, or the time is up.
    fn fill(&mut self, buffer: &mut [u8], end: Instant) -> Option<()> {
        let mut filled = 0;

        while filled < buffer.len() {
            let left = Timespec::try_from(end.checked_duration_since(Instant::now())?).ok()?;

            match poll(&mut [PollFd::new(&self.output, PollFlags::IN)], Some(&left)) {
                Ok(0) => return None,
                Ok(_) => {}
                Err(Errno::INTR) => continue,
                Err(_) => return None,
            }

            match self.output.read(buffer.get_mut(filled..)?) {
                Ok(0) | Err(_) => return None,
                Ok(count) => filled += count,
            }
        }

        Some(())
    }
}

impl Drop for Parser {
    fn drop(&mut self) {
        self.child.kill().ok();
        self.child.wait().ok();
    }
}

fn send(to: &mut impl Write, bytes: &[u8]) -> io::Result<()> {
    let length = u32::try_from(bytes.len()).map_err(|_| io::Error::from(io::ErrorKind::InvalidInput))?;

    to.write_all(&length.to_le_bytes())?;
    to.write_all(bytes)?;
    to.flush()
}

/// The child: it parses each source it is sent, under its own limits, until no more come.
pub fn parse_names() -> ExitCode {
    // Not every system takes a limit on memory; the limits on the file and the time hold everywhere.
    setrlimit(Resource::As, Rlimit { current: Some(MEMORY_MOST), maximum: Some(MEMORY_MOST) }).ok();
    setrlimit(Resource::Cpu, Rlimit { current: Some(PROCESSOR_SECONDS_MOST), maximum: Some(PROCESSOR_SECONDS_MOST) })
        .ok();

    let mut input = io::stdin().lock();
    let mut output = io::stdout().lock();

    loop {
        let Ok(path) = received(&mut input) else { return ExitCode::FAILURE };
        let Some(path) = path else { return ExitCode::SUCCESS };
        let Ok(Some(source)) = received(&mut input) else { return ExitCode::FAILURE };
        let names = symbols::names(&String::from_utf8_lossy(&path), &String::from_utf8_lossy(&source));
        let Ok(answer) = serde_json::to_vec(&names) else { return ExitCode::FAILURE };

        if send(&mut output, &answer).is_err() {
            return ExitCode::FAILURE;
        }
    }
}

/// The next piece the parent sends; none once it sends no more.
fn received(input: &mut impl Read) -> io::Result<Option<Vec<u8>>> {
    let mut length = [0_u8; 4];

    if input.read_exact(&mut length).is_err() {
        return Ok(None);
    }

    let size = usize::try_from(u32::from_le_bytes(length))
        .ok()
        .filter(|size| *size <= SOURCE_BYTES_MOST)
        .ok_or_else(|| io::Error::from(io::ErrorKind::InvalidData))?;
    let mut piece = vec![0_u8; size];

    input.read_exact(&mut piece)?;

    Ok(Some(piece))
}
