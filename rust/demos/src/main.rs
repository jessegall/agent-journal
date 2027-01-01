//! Shows a running demo at an address of its own, such as `shop-k3f9.localhost:54720`, only to who is signed in.

use std::env;
use std::io;
use std::sync::Arc;
use std::time::Duration;

use demos::journal::HttpJournal;
use demos::proxy::Proxy;
use hyper::server::conn::http1;
use hyper::service::service_fn;
use hyper_util::rt::{TokioIo, TokioTimer};
use tokio::net::TcpListener;
use tokio::sync::Semaphore;

/// The port demos are addressed at, on both loopback addresses of the machine.
const PORT: u16 = 54720;

/// The connections open at once.
const MOST_CONNECTIONS: usize = 256;

/// How long a browser may take to send the head of a request.
const HEADER_PATIENCE: Duration = Duration::from_secs(10);

#[tokio::main(flavor = "current_thread")]
async fn main() -> io::Result<()> {
    let listen = env::var("DEMOS_LISTEN").unwrap_or_else(|_| format!("0.0.0.0:{PORT}"));
    let journal = env::var("DEMOS_JOURNAL").unwrap_or_else(|_| "web:54722".to_owned());
    let listener = TcpListener::bind(listen).await?;
    let proxy = Proxy::new(HttpJournal::new(journal), PORT);
    let places = Arc::new(Semaphore::new(MOST_CONNECTIONS));

    loop {
        let Ok((stream, _)) = listener.accept().await else {
            continue;
        };
        let Ok(place) = Arc::clone(&places).try_acquire_owned() else {
            continue;
        };
        let proxy = Arc::clone(&proxy);

        tokio::spawn(async move {
            let _place = place;
            let served = http1::Builder::new()
                .timer(TokioTimer::new())
                .header_read_timeout(HEADER_PATIENCE)
                .max_buf_size(64 * 1024)
                .serve_connection(TokioIo::new(stream), service_fn(move |request| Arc::clone(&proxy).answer(request)));

            // A browser that goes away ends its connection with a fault, which needs no word.
            let _ = served.await;
        });
    }
}
