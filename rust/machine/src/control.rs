//! How the commands of the user reach the program that runs: a socket in the folder, so only that user can.

use std::io;
use std::time::Duration;

use tokio::io::{AsyncBufReadExt, AsyncReadExt, AsyncWriteExt, BufReader};
use tokio::net::{UnixListener, UnixStream};

use crate::Folder;

/// The socket of the program that runs.
const FILE: &str = "keeper.sock";

/// How long one side waits for the other.
const PATIENCE: Duration = Duration::from_secs(5);

/// How long after a stop it is looked whether the program ended.
const LOOK_AGAIN: Duration = Duration::from_millis(50);

/// The most bytes of a word or an answer.
const MOST_BYTES: u64 = 4096;

/// What a command asks.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
pub enum Word {
    /// Which version runs and since when.
    Status,
    /// Read what is allowed anew.
    Allow,
    /// End.
    Stop,
}

impl Word {
    fn as_str(self) -> &'static str {
        match self {
            Self::Status => "status",
            Self::Allow => "allow",
            Self::Stop => "stop",
        }
    }
}

/// Asks the program that runs; none when none does.
pub async fn ask(folder: &Folder, word: Word) -> Option<String> {
    let asked = async {
        let mut stream = UnixStream::connect(folder.file(FILE)).await?;
        let mut answer = String::new();

        stream.write_all(format!("{}\n", word.as_str()).as_bytes()).await?;
        stream.take(MOST_BYTES).read_to_string(&mut answer).await?;

        io::Result::Ok(answer)
    };

    tokio::time::timeout(PATIENCE, asked).await.ok()?.ok()
}

/// Ends the program that runs, and says whether none runs now: one that does not answer goes on.
pub async fn stop(folder: &Folder) -> bool {
    let ended = async {
        while let Ok(mut stream) = UnixStream::connect(folder.file(FILE)).await {
            stream.write_all(format!("{}\n", Word::Stop.as_str()).as_bytes()).await.ok();
            stream.take(MOST_BYTES).read_to_end(&mut Vec::new()).await.ok();
            tokio::time::sleep(LOOK_AGAIN).await;
        }
    };

    tokio::time::timeout(PATIENCE, ended).await.is_ok()
}

/// Listens as the one program of this user. None when another one runs already.
pub async fn listen(folder: &Folder) -> io::Result<Option<UnixListener>> {
    if ask(folder, Word::Status).await.is_some() {
        return Ok(None);
    }

    folder.remove(FILE).map_err(|_| io::Error::from(io::ErrorKind::PermissionDenied))?;

    UnixListener::bind(folder.file(FILE)).map(Some)
}

/// Reads the word of one that connected; none for any other line.
pub(crate) async fn word_of(stream: &mut UnixStream) -> Option<Word> {
    let mut line = String::new();
    let mut reader = BufReader::new(stream.take(MOST_BYTES));

    tokio::time::timeout(PATIENCE, reader.read_line(&mut line)).await.ok()?.ok()?;

    [Word::Status, Word::Allow, Word::Stop].into_iter().find(|word| word.as_str() == line.trim_end())
}
