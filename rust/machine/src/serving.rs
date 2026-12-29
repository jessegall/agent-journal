//! Coming back: after a closed connection soon, after a failed try ever later, and at once after waking or a change of
//! network.

use std::future::Future;
use std::net::{IpAddr, UdpSocket};
use std::time::{Duration, Instant, SystemTime};

use aws_lc_rs::rand::{SecureRandom, SystemRandom};
use tokio::sync::{mpsc, watch};

use crate::{Call, Calls, Transport};

/// The longest wait between two tries.
const LONGEST_WAIT: u64 = 30_000;

/// The most a wait after a closed connection takes, so many machines do not come at once.
const MOST_AFTER_CLOSE: u64 = 3_000;

/// How often it is looked whether the machine slept or changed its network. Nothing is sent for it.
const LOOK_EVERY: Duration = Duration::from_secs(5);

/// How far the clock may run ahead of the time the program was awake before the machine slept.
const MOST_DRIFT: Duration = Duration::from_secs(10);

/// An address of the range for documents, which no packet is sent to: it only tells which way out is used.
const ELSEWHERE: &str = "192.0.2.1:9";

/// How long to wait before the next try.
#[derive(Clone, Copy, Debug, Default)]
pub struct Waits {
    failed: u32,
}

impl Waits {
    /// After a try that did not reach the journal: 1, 2, 4 up to 30 seconds, each a little different. The chance is a
    /// number from 0 to 999.
    pub fn after_failure(&mut self, chance: u64) -> Duration {
        let plain = 1_000_u64.saturating_mul(1 << self.failed.min(5)).min(LONGEST_WAIT);

        self.failed = self.failed.saturating_add(1);

        Duration::from_millis(plain * (800 + chance % 1_000 * 400 / 1_000) / 1_000)
    }

    /// After a connection that was closed: a chance wait of 3 seconds at most.
    pub fn after_close(&mut self, chance: u64) -> Duration {
        self.failed = 0;

        Duration::from_millis(chance % MOST_AFTER_CLOSE)
    }
}

fn chance() -> u64 {
    let mut bytes = [0_u8; 8];

    SystemRandom::new().fill(&mut bytes).ok();

    u64::from_le_bytes(bytes)
}

/// Says when the machine woke or left by another way.
pub(crate) async fn watch_world(woken: watch::Sender<u64>) {
    let mut wall = SystemTime::now();
    let mut awake = Instant::now();
    let mut way = way_out();

    loop {
        tokio::time::sleep(LOOK_EVERY).await;

        let passed = SystemTime::now().duration_since(wall).unwrap_or_default();
        let slept = passed > awake.elapsed() + MOST_DRIFT;
        let now = way_out();
        let moved = now != way && now.is_some();

        (wall, awake, way) = (SystemTime::now(), Instant::now(), now);

        if slept || moved {
            woken.send_modify(|times| *times = times.wrapping_add(1));
        }
    }
}

/// The address the machine would leave with; none without a network.
fn way_out() -> Option<IpAddr> {
    let socket = UdpSocket::bind("0.0.0.0:0").ok()?;

    socket.connect(ELSEWHERE).ok()?;

    socket.local_addr().ok().map(|address| address.ip())
}

/// Connects and hands each request on, for as long as somebody takes them. `woken` changes when the machine woke or
/// changed its network, and `unreachable` is told of each try that failed.
pub async fn serve<T: Transport>(
    transport: T,
    requests: mpsc::Sender<Call>,
    woken: watch::Receiver<u64>,
    unreachable: impl FnMut() + Send,
) {
    serve_until(transport, requests, woken, unreachable, std::future::pending()).await;
}

/// Connects until the keeper asks the current connection to close.
pub(crate) async fn serve_until<T: Transport>(
    mut transport: T,
    requests: mpsc::Sender<Call>,
    mut woken: watch::Receiver<u64>,
    mut unreachable: impl FnMut() + Send,
    stop: impl Future<Output = ()> + Send,
) {
    let mut waits = Waits::default();
    tokio::pin!(stop);

    while !requests.is_closed() {
        woken.borrow_and_update();

        let opened = tokio::select! {
            opened = transport.open() => opened,
            Ok(()) = woken.changed() => continue,
            () = &mut stop => return,
        };
        let pause = match opened {
            Ok(mut calls) => {
                let closed = async {
                    while let Some(call) = calls.next().await {
                        if requests.send(call).await.is_err() {
                            break;
                        }
                    }
                };

                let stopping = tokio::select! {
                    () = closed => false,
                    // What was open before is most likely gone, so it is opened anew at once.
                    Ok(()) = woken.changed() => continue,
                    () = &mut stop => true,
                };

                if stopping {
                    calls.close().await;

                    return;
                }

                waits.after_close(chance())
            }
            Err(_) => {
                unreachable();
                waits.after_failure(chance())
            }
        };

        tokio::select! {
            () = tokio::time::sleep(pause) => {}
            Ok(()) = woken.changed() => {}
            () = &mut stop => return,
        }
    }
}
