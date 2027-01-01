//! The one task that follows a stream, keeps its recovery folder and answers for it.

use crate::store::{Store, Wrote};
use crate::{BufferBudget, DiskLedger, Fragment};
use std::collections::VecDeque;
use std::io;
use std::path::PathBuf;
use std::time::Duration;
use tokio::io::BufReader;
use tokio::net::UnixStream;
use tokio::sync::{mpsc, oneshot, watch};
use tokio::task::JoinHandle;
use tokio::time::Instant;

/// How long a writer waits before it asks a disk that refused it again.
const RETRY: Duration = Duration::from_millis(200);
/// The most one stream holds in memory only, so that it never takes the room of the others.
const KEPT_BYTES: usize = 1024 * 1024;

/// How far a stream can be read and whether it ended.
#[derive(Clone, Copy)]
pub(crate) struct Progress {
    pub(crate) position: u64,
    pub(crate) ended: Option<bool>,
}

/// What a receiver gets next.
pub(crate) enum Part {
    /// Some of what follows is only in memory, and is lost when the program ends now.
    AtRisk,
    Bytes {
        end: u64,
        complete: bool,
        bytes: Vec<u8>,
    },
}

/// What a writer is asked.
pub(crate) enum Ask {
    /// A new receiver starts; the answer is the confirmed position, or none for an unreadable folder.
    Subscribe(oneshot::Sender<Option<u64>>),
    /// The risk, or the first fragment that ends after this position.
    Next(u64, oneshot::Sender<io::Result<Option<Part>>>),
    /// The receiver confirms this position.
    Receipt(u64, oneshot::Sender<bool>),
    /// Stop reading the source.
    Stop(oneshot::Sender<bool>),
}

/// The way to reach the writer of one stream.
#[derive(Clone)]
pub(crate) struct Handle {
    pub(crate) asks: mpsc::Sender<Ask>,
    pub(crate) seen: watch::Receiver<Progress>,
}

struct Source {
    fragments: mpsc::Receiver<Fragment>,
    reader: JoinHandle<io::Result<()>>,
}

/// Whether the receiver still has to hear that the answer is at risk.
#[derive(Clone, Copy, PartialEq, Eq)]
enum Risk {
    None,
    Untold,
    Told,
}

struct Writer {
    store: Option<Box<Store>>,
    source: Option<Source>,
    /// Fragments read and not yet on disk, oldest first.
    waiting: VecDeque<Fragment>,
    /// How many of the oldest waiting fragments a receiver may read from memory.
    kept: usize,
    budget: BufferBudget,
    progress: watch::Sender<Progress>,
    clean: bool,
    /// When a disk that refused a write is asked again.
    retry: Option<Instant>,
    risk: Risk,
}

impl Writer {
    fn new(store: Store, source: Option<Source>, budget: BufferBudget, progress: watch::Sender<Progress>) -> Self {
        Self {
            store: Some(Box::new(store)),
            clean: source.is_some(),
            source,
            waiting: VecDeque::new(),
            kept: 0,
            budget,
            progress,
            retry: None,
            risk: Risk::None,
        }
    }
}

/// Follows the driver socket of this name, answering once the stream stands or is refused.
pub(crate) fn follow(
    drivers: PathBuf,
    folder: PathBuf,
    name: String,
    ledger: DiskLedger,
    budget: BufferBudget,
    answer: oneshot::Sender<bool>,
) -> Handle {
    let (asks, asked) = mpsc::channel(8);
    let (progress, seen) = watch::channel(Progress { position: 0, ended: None });
    let freed = ledger.freed();
    tokio::spawn(async move {
        let Ok(source) = UnixStream::connect(drivers.join(name)).await else {
            let _ = answer.send(false);
            return;
        };
        let stream = ledger.stream();
        let Ok(Ok(store)) = tokio::task::spawn_blocking(move || Store::create(folder, stream)).await else {
            let _ = answer.send(false);
            return;
        };
        let (sender, fragments) = mpsc::channel(1);
        let shared = budget.clone();
        let reader = tokio::spawn(crate::read_fragments(BufReader::new(source), 0, sender, budget));
        let _ = answer.send(true);
        Writer::new(store, Some(Source { fragments, reader }), shared, progress).run(asked, freed).await;
    });
    Handle { asks, seen }
}

/// Keeps a stream left on disk, whose source is gone and which therefore ended interrupted.
pub(crate) fn keep(store: Store, ledger: &DiskLedger, budget: BufferBudget) -> Handle {
    let (asks, asked) = mpsc::channel(8);
    let (progress, seen) = watch::channel(Progress { position: store.durable(), ended: Some(false) });
    tokio::spawn(Writer::new(store, None, budget, progress).run(asked, ledger.freed()));
    Handle { asks, seen }
}

/// Waits for the next fragment of a source.
async fn next(source: &mut Option<Source>) -> Option<Fragment> {
    source.as_mut()?.fragments.recv().await
}

impl Writer {
    /// Takes fragments and requests in turn until nobody can ask anymore.
    async fn run(mut self, mut asked: mpsc::Receiver<Ask>, mut freed: watch::Receiver<u64>) {
        loop {
            // A fragment that fits neither disk nor memory holds its source.
            let held = self.waiting.len() > self.kept;
            let waiting = !self.waiting.is_empty();
            let retry = self.retry.unwrap_or_else(Instant::now);
            tokio::select! {
                ask = asked.recv() => {
                    let Some(ask) = ask else { return };
                    self.answer(ask).await;
                }
                fragment = next(&mut self.source), if !held && self.source.is_some() => match fragment {
                    Some(fragment) => {
                        self.waiting.push_back(fragment);
                        // A disk that refused is asked again in its own time, not for every fragment.
                        if self.retry.is_some() { self.keep(); } else { self.settle().await; }
                    }
                    None => {
                        self.close_source().await;
                        self.settle().await;
                    }
                },
                changed = freed.changed(), if waiting => if changed.is_ok() { self.settle().await },
                () = tokio::time::sleep_until(retry), if waiting && self.retry.is_some() => self.settle().await,
            }
        }
    }

    /// Runs file work away from the other streams.
    async fn on_store<T: Send + 'static>(
        &mut self,
        job: impl FnOnce(&mut Store) -> T + Send + 'static,
    ) -> io::Result<T> {
        let mut store = self.store.take().ok_or_else(|| io::Error::other("storage lost"))?;
        let (store, result) = tokio::task::spawn_blocking(move || {
            let result = job(&mut store);
            (store, result)
        })
        .await
        .map_err(|_| io::Error::other("storage stopped"))?;
        self.store = Some(store);
        Ok(result)
    }

    /// Notes how the reader of the source ended.
    async fn close_source(&mut self) {
        let Some(source) = self.source.take() else { return };
        self.clean &= matches!(source.reader.await, Ok(Ok(())));
    }

    /// Writes what waits, keeps in memory what the disk refuses, and ends a finished stream.
    async fn settle(&mut self) {
        self.retry = None;
        while let Some(fragment) = self.waiting.pop_front() {
            let written = self
                .on_store(move |store| (store.write(fragment.position, fragment.complete, &fragment.bytes), fragment))
                .await;
            let Ok((wrote, fragment)) = written else { return };
            if wrote == Wrote::Stored {
                self.kept = self.kept.saturating_sub(1);
                self.advance(fragment.position);
                continue;
            }
            self.waiting.push_front(fragment);
            if wrote == Wrote::Failed {
                self.retry = Instant::now().checked_add(RETRY);
                self.keep();
            }
            break;
        }
        self.finish();
        if self.waiting.is_empty() && self.source.is_none() {
            let _ = self.on_store(Store::seal).await;
        }
    }

    /// Lets receivers read waiting fragments from memory, as far as there is room.
    fn keep(&mut self) {
        let mut bytes: usize = self.waiting.iter().take(self.kept).map(Fragment::memory).sum();
        while let Some(fragment) = self.waiting.get_mut(self.kept) {
            bytes += fragment.memory();
            if bytes > KEPT_BYTES || !self.budget.keep(fragment) {
                break;
            }
            let position = fragment.position;
            self.kept += 1;
            if self.risk == Risk::None {
                self.risk = Risk::Untold;
                eprintln!("message-center: the disk refused an answer, which goes on in memory");
            }
            self.advance(position);
        }
        self.finish();
    }

    /// Tells how far the stream can be read.
    fn advance(&self, position: u64) {
        self.progress.send_modify(|progress| progress.position = progress.position.max(position));
    }

    /// Ends a stream once its source is gone and all of it can be read.
    fn finish(&self) {
        if self.source.is_some() || self.waiting.len() > self.kept || self.progress.borrow().ended.is_some() {
            return;
        }
        let clean = self.clean;
        self.progress.send_modify(|progress| progress.ended = Some(clean));
    }

    /// Answers one request.
    async fn answer(&mut self, ask: Ask) {
        match ask {
            Ask::Subscribe(answer) => {
                let confirmed = self.on_store(|store| store.rewind().ok().map(|()| store.confirmed())).await;
                let _ = answer.send(confirmed.ok().flatten());
            }
            Ask::Next(after, answer) => {
                let _ = answer.send(self.part_after(after).await);
            }
            Ask::Receipt(position, answer) => {
                let accepted = self.receipt(position).await;
                let _ = answer.send(accepted);
                self.settle().await;
            }
            Ask::Stop(answer) => {
                let stopped = self.stop().await;
                let _ = answer.send(stopped);
            }
        }
    }

    /// The risk once, then what is on disk after this position, then what is only in memory.
    async fn part_after(&mut self, after: u64) -> io::Result<Option<Part>> {
        if self.risk == Risk::Untold {
            self.risk = Risk::Told;
            return Ok(Some(Part::AtRisk));
        }
        let read = self
            .on_store(move |store| {
                if after >= store.durable() {
                    return Ok(None);
                }
                store.read_after(after)
            })
            .await??;
        if let Some((end, complete, bytes)) = read {
            return Ok(Some(Part::Bytes { end, complete, bytes }));
        }
        let kept = self.waiting.iter().take(self.kept).find(|fragment| fragment.position > after);
        Ok(kept.map(|fragment| Part::Bytes {
            end: fragment.position,
            complete: fragment.complete,
            bytes: fragment.bytes.clone(),
        }))
    }

    /// Stores a confirmed position when a line ends there, on disk or in memory.
    async fn receipt(&mut self, position: u64) -> bool {
        let in_memory =
            self.waiting.iter().take(self.kept).any(|fragment| fragment.complete && fragment.position == position);
        let accepted = self
            .on_store(move |store| {
                if position < store.confirmed() {
                    return false;
                }
                if position == store.confirmed() {
                    return true;
                }
                (in_memory || store.has_line_end(position).unwrap_or(false)) && store.confirm(position).is_ok()
            })
            .await
            .unwrap_or(false);
        // What the receiver has need not be written anymore.
        while accepted && self.kept > 0 && self.waiting.front().is_some_and(|fragment| fragment.position <= position) {
            self.waiting.pop_front();
            self.kept -= 1;
        }
        accepted
    }

    /// Cuts the source off, keeping what was read from it.
    async fn stop(&mut self) -> bool {
        let Some(mut source) = self.source.take() else { return false };
        source.reader.abort();
        let _ = source.reader.await;
        while let Ok(fragment) = source.fragments.try_recv() {
            self.waiting.push_back(fragment);
        }
        self.clean = false;
        self.settle().await;
        true
    }
}
