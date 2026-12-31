//! The folders on machines of users whose files PHP asks about. The program there comes with a key that PHP announced for
//! this one start; it answers questions about its folder and can ask nothing itself.

use std::collections::HashMap;
use std::sync::{Arc, Mutex};
use std::time::Duration;

use journal_socket::{read_frame, write_frame};
use serde::Deserialize;
use tokio::io::{AsyncRead, AsyncWrite};
use tokio::sync::{mpsc, oneshot};
use tokio::time::{Instant, timeout};
use wire::Digest;

use crate::held;

/// The path the program connects to.
pub(crate) const PATH: &str = "/folder-files";

/// The most bytes of a question.
pub(crate) const MOST_QUESTION_BYTES: usize = 8 * 1024;

/// The most bytes of an answer: a text of 2 MB of which every byte is written as six.
const MOST_ANSWER_BYTES: usize = 13 * 1024 * 1024;

/// The most folders that are expected or connected at once.
const MOST_FOLDERS: usize = 200;

/// How long a key waits for the program that was started with it.
const EXPECTED: Duration = Duration::from_secs(120);

/// How long the program has for an answer.
const PATIENCE: Duration = Duration::from_secs(10);

/// What PHP announces: the digest of the key, never the key itself.
#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
pub(crate) struct Announced {
    pub(crate) key: Digest,
}

struct Question {
    body: Vec<u8>,
    answer: oneshot::Sender<Vec<u8>>,
}

struct Expected {
    key: Digest,
    until: Instant,
}

#[derive(Default)]
struct Inner {
    expected: HashMap<String, Expected>,
    connected: HashMap<String, mpsc::Sender<Question>>,
}

/// The folders that are expected and those that are connected.
#[derive(Default)]
pub struct Folders {
    inner: Mutex<Inner>,
}

impl Folders {
    /// Lets the program with this key in, once and for a short while. Whether there was room for it.
    pub(crate) fn expect(&self, folder: &str, key: Digest) -> bool {
        let mut inner = held(&self.inner);

        inner.expected.retain(|_, expected| expected.until > Instant::now());

        if inner.expected.len() + inner.connected.len() >= MOST_FOLDERS {
            return false;
        }

        inner.expected.insert(folder.to_owned(), Expected { key, until: Instant::now() + EXPECTED });

        true
    }

    /// The folder this key was announced for, which it opens only this once.
    pub(crate) fn admit(&self, key: &str) -> Option<String> {
        let key = Digest::of(key.as_bytes());
        let mut inner = held(&self.inner);
        let folder = inner
            .expected
            .iter()
            .find(|(_, expected)| expected.key == key && expected.until > Instant::now())
            .map(|(folder, _)| folder.clone())?;

        inner.expected.remove(&folder);

        Some(folder)
    }

    /// Passes the questions about the folder on, one after the other, until the program goes or another one takes its
    /// place.
    pub(crate) async fn serve<S: AsyncRead + AsyncWrite + Unpin>(self: Arc<Self>, folder: String, mut stream: S) {
        let (send, mut questions) = mpsc::channel::<Question>(16);

        held(&self.inner).connected.insert(folder.clone(), send.clone());

        loop {
            let question = tokio::select! {
                question = questions.recv() => question,
                // It says nothing unasked, so whatever comes here ends it, as its own end does.
                _ = read_frame(&mut stream, 0) => None,
            };
            let Some(question) = question else { break };
            let answered = timeout(PATIENCE, async {
                write_frame(&mut stream, &question.body).await?;

                read_frame(&mut stream, MOST_ANSWER_BYTES).await
            });
            // A late answer would be taken for that of the next question.
            let Ok(Ok(Some(answer))) = answered.await else { break };

            question.answer.send(answer).ok();
        }

        let mut inner = held(&self.inner);

        if inner.connected.get(&folder).is_some_and(|connected| connected.same_channel(&send)) {
            inner.connected.remove(&folder);
        }
    }

    /// What the program of the folder answers; none when it is not connected or gives no answer in time.
    pub(crate) async fn ask(&self, folder: &str, body: Vec<u8>) -> Option<Vec<u8>> {
        let connected = held(&self.inner).connected.get(folder).cloned()?;
        let (answer, answered) = oneshot::channel();

        connected.send(Question { body, answer }).await.ok()?;

        answered.await.ok()
    }
}
