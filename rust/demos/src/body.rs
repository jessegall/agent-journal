//! The body of an answer: the app's bytes while the grant holds, and an end with a fault once it does not.

use std::pin::Pin;
use std::sync::Arc;
use std::sync::atomic::{AtomicBool, Ordering};
use std::task::{Context, Poll};

use bytes::Bytes;
use http_body::{Frame, SizeHint};
use http_body_util::BodyExt;
use http_body_util::combinators::UnsyncBoxBody;
use hyper::body::Incoming;
use tokio::sync::mpsc;
use tokio::task::JoinHandle;
use tokio::time::{Instant, interval_at};

use crate::journal::{Journal, Standing};
use crate::proxy::{CHECK_SECONDS, Proxy, TICKS_PER_USE, seconds};

/// Why a body ends before its last byte.
pub type BoxError = Box<dyn std::error::Error + Send + Sync>;

/// The body of an answer, whatever it comes from.
pub type Body = UnsyncBoxBody<Bytes, BoxError>;

/// The visit a body is for, as far as its watch needs it.
pub(crate) struct Held {
    pub origin: String,
    pub grant: String,
}

/// The app's answer as the browser reads it, watched for as long as it stays open.
pub(crate) struct Watched {
    frames: mpsc::Receiver<Result<Frame<Bytes>, BoxError>>,
    revoked: Arc<AtomicBool>,
    size: SizeHint,
    ended: bool,
}

impl Watched {
    /// Reads the app's answer in a task of its own, which asks the journal whether the grant still holds, says the run is
    /// used, and ends both when it no longer does or the browser is gone.
    pub(crate) fn body<J: Journal, E>(
        mut app: Incoming,
        connection: JoinHandle<E>,
        proxy: Arc<Proxy<J>>,
        held: Held,
        standing: Standing,
    ) -> Body
    where
        E: Send + 'static,
    {
        let (sender, frames) = mpsc::channel(1);
        let revoked = Arc::new(AtomicBool::new(false));
        let size = http_body::Body::size_hint(&app);
        let ending = Arc::clone(&revoked);

        tokio::spawn(async move {
            let mut ticker = interval_at(Instant::now() + seconds(CHECK_SECONDS), seconds(CHECK_SECONDS));
            let mut ticks = 0;
            let mut waiting = None;

            loop {
                tokio::select! {
                    frame = app.frame(), if waiting.is_none() => match frame {
                        Some(Ok(frame)) => waiting = Some(frame),
                        Some(Err(fault)) => {
                            let _ = sender.send(Err(BoxError::from(fault))).await;

                            break;
                        }
                        None => break,
                    },
                    place = sender.reserve(), if waiting.is_some() => match (place, waiting.take()) {
                        (Ok(place), Some(frame)) => place.send(Ok(frame)),
                        _ => break,
                    },
                    () = sender.closed() => break,
                    _ = ticker.tick() => {
                        if !proxy.holds(&held, &standing).await {
                            ending.store(true, Ordering::Release);
                            let _ = sender.try_send(Err(BoxError::from(crate::proxy::gone())));

                            break;
                        }

                        ticks += 1;

                        if ticks % TICKS_PER_USE == 0 {
                            note(&proxy, &standing);
                        }
                    }
                }
            }

            connection.abort();
            note(&proxy, &standing);
        });

        Watched { frames, revoked, size, ended: false }.boxed_unsync()
    }
}

/// Says the run of the standing was used.
fn note<J: Journal>(proxy: &Arc<Proxy<J>>, standing: &Standing) {
    if let (Some(demo), Some(run)) = (&standing.demo, standing.run) {
        proxy.note_use(demo.clone(), run);
    }
}

impl http_body::Body for Watched {
    type Data = Bytes;
    type Error = BoxError;

    fn poll_frame(mut self: Pin<&mut Self>, context: &mut Context<'_>) -> Poll<Option<Result<Frame<Bytes>, BoxError>>> {
        if self.ended {
            return Poll::Ready(None);
        }

        if self.revoked.load(Ordering::Acquire) {
            self.ended = true;

            return Poll::Ready(Some(Err(BoxError::from(crate::proxy::gone()))));
        }

        self.frames.poll_recv(context)
    }

    fn size_hint(&self) -> SizeHint {
        self.size
    }
}
