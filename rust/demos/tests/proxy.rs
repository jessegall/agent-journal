//! The proxy in front of an app of its own behind a socket, with a journal that says what the test sets.

use std::convert::Infallible;
use std::io;
use std::path::PathBuf;
use std::sync::atomic::{AtomicBool, AtomicUsize, Ordering};
use std::sync::{Arc, Mutex, PoisonError};

use bytes::Bytes;
use demos::journal::{Arrival, Away, Journal, Standing};
use demos::proxy::Proxy;
use http::{Request, Response, StatusCode};
use http_body_util::{BodyExt, Full};
use hyper::body::{Frame, Incoming};
use hyper::server::conn::http1;
use hyper::service::service_fn;
use hyper_util::rt::TokioIo;
use tokio::net::UnixListener;
use tokio::sync::mpsc;

const HOST: &str = "shop-k3f9.localhost:54720";
const ORIGIN: &str = "http://shop-k3f9.localhost:54720";
const LAUNCH: &str = "http://localhost:54700/demos/shop/open";

/// What the fake journal holds, as the test sets it.
#[derive(Default)]
struct Held {
    socket: Mutex<String>,
    signed_out: AtomicBool,
    used: AtomicUsize,
    tickets: Mutex<Vec<String>>,
    asked: Mutex<Vec<(String, String)>>,
    questions: AtomicUsize,
    waiting: AtomicUsize,
    most_waiting: AtomicUsize,
}

#[derive(Clone)]
struct Fake(Arc<Held>);

impl Journal for Fake {
    async fn open(&self, arrival: &Arrival<'_>) -> Result<Option<String>, Away> {
        let mut tickets = self.0.tickets.lock().unwrap_or_else(PoisonError::into_inner);

        self.0
            .asked
            .lock()
            .unwrap_or_else(PoisonError::into_inner)
            .push((arrival.host.to_owned(), arrival.origin.to_owned()));

        let held = tickets.iter().position(|ticket| ticket == arrival.ticket);

        Ok(held.map(|at| {
            tickets.remove(at);

            "grant".to_owned()
        }))
    }

    async fn standing(&self, host: &str, grant: Option<&str>) -> Result<Standing, Away> {
        self.0.questions.fetch_add(1, Ordering::SeqCst);
        self.0.most_waiting.fetch_max(self.0.waiting.fetch_add(1, Ordering::SeqCst) + 1, Ordering::SeqCst);
        tokio::task::yield_now().await;
        self.0.waiting.fetch_sub(1, Ordering::SeqCst);

        if host != ORIGIN {
            return Ok(Standing::default());
        }

        let holds = grant == Some("grant") && !self.0.signed_out.load(Ordering::SeqCst);

        Ok(Standing {
            launch: Some(LAUNCH.to_owned()),
            cookies: vec!["journal_session".to_owned()],
            socket: holds.then(|| self.0.socket.lock().unwrap_or_else(PoisonError::into_inner).clone()),
            demo: holds.then(|| "demo".to_owned()),
            run: holds.then_some(3),
        })
    }

    async fn used(&self, _demo: &str, _run: u64) -> Result<(), Away> {
        self.0.used.fetch_add(1, Ordering::SeqCst);

        Ok(())
    }
}

/// An app body that stays open until its sender goes.
struct Stream(mpsc::Receiver<Bytes>);

impl hyper::body::Body for Stream {
    type Data = Bytes;
    type Error = Infallible;

    fn poll_frame(
        mut self: std::pin::Pin<&mut Self>,
        context: &mut std::task::Context<'_>,
    ) -> std::task::Poll<Option<Result<Frame<Bytes>, Infallible>>> {
        self.0.poll_recv(context).map(|part| part.map(|bytes| Ok(Frame::data(bytes))))
    }
}

/// The app: what it got is echoed, `/stream` stays open.
async fn app(
    request: Request<Incoming>,
    open: Arc<Mutex<Option<mpsc::Sender<Bytes>>>>,
) -> Result<Response<http_body_util::combinators::BoxBody<Bytes, Infallible>>, Infallible> {
    if request.uri().path() == "/stream" {
        let (sender, parts) = mpsc::channel(4);

        sender.send(Bytes::from_static(b"first")).await.ok();
        *open.lock().unwrap_or_else(PoisonError::into_inner) = Some(sender);

        return Ok(Response::new(Stream(parts).boxed()));
    }

    let mut got = format!("{} {}", request.method(), request.uri());

    for (name, value) in request.headers() {
        got.push_str(&format!("\n{name}: {}", value.to_str().unwrap_or_default()));
    }

    let mut response = Response::new(Full::new(Bytes::from(got)).boxed());

    response.headers_mut().append("set-cookie", http::HeaderValue::from_static("app=1; Domain=localhost"));
    response.headers_mut().append("set-cookie", http::HeaderValue::from_static("journal_demo=mine"));

    Ok(response)
}

/// A running app on a socket, and the journal that knows of it.
struct World {
    proxy: Arc<Proxy<Fake>>,
    held: Arc<Held>,
    open: Arc<Mutex<Option<mpsc::Sender<Bytes>>>>,
    folder: PathBuf,
}

impl World {
    fn new(name: &str) -> io::Result<Self> {
        let folder = std::env::temp_dir().join(format!("demos-{name}-{}", std::process::id()));

        std::fs::create_dir_all(&folder)?;

        let socket = folder.join("app.sock");
        let _ = std::fs::remove_file(&socket);
        let listener = UnixListener::bind(&socket)?;
        let open: Arc<Mutex<Option<mpsc::Sender<Bytes>>>> = Arc::default();
        let serving = Arc::clone(&open);

        tokio::spawn(async move {
            while let Ok((stream, _)) = listener.accept().await {
                let open = Arc::clone(&serving);

                tokio::spawn(
                    http1::Builder::new()
                        .serve_connection(TokioIo::new(stream), service_fn(move |request| app(request, open.clone()))),
                );
            }
        });

        let held = Arc::new(Held::default());

        *held.socket.lock().unwrap_or_else(PoisonError::into_inner) = socket.display().to_string();

        Ok(Self { proxy: Proxy::new(Fake(Arc::clone(&held)), 54720), held, open, folder })
    }

    async fn ask(&self, method: &str, path: &str, headers: &[(&str, &str)], body: &str) -> io::Result<Answer> {
        let mut request = Request::builder().method(method).uri(path);

        if !headers.iter().any(|(name, _)| *name == "host") {
            request = request.header("host", HOST);
        }

        for (name, value) in headers {
            request = request.header(*name, *value);
        }

        let request = request.body(Full::new(Bytes::from(body.to_owned()))).map_err(io::Error::other)?;
        let answered = Arc::clone(&self.proxy).answer(request).await.map_err(io::Error::other)?;
        let (head, body) = answered.into_parts();
        let body = body.collect().await.map_err(io::Error::other)?.to_bytes();

        Ok(Answer { head, body: String::from_utf8_lossy(&body).into_owned() })
    }
}

impl Drop for World {
    fn drop(&mut self) {
        let _ = std::fs::remove_dir_all(&self.folder);
    }
}

struct Answer {
    head: http::response::Parts,
    body: String,
}

impl Answer {
    fn header(&self, name: &str) -> Vec<&str> {
        self.head.headers.get_all(name).iter().filter_map(|value| value.to_str().ok()).collect()
    }
}

const VISIT: [(&str, &str); 2] = [("sec-fetch-mode", "navigate"), ("sec-fetch-dest", "document")];

const EXCHANGE: [(&str, &str); 5] = [
    ("sec-fetch-site", "cross-site"),
    ("sec-fetch-mode", "navigate"),
    ("sec-fetch-dest", "document"),
    ("content-type", "application/x-www-form-urlencoded"),
    ("origin", "http://localhost:54700"),
];

const INSIDE: [(&str, &str); 2] = [("sec-fetch-site", "same-origin"), ("cookie", "journal_demo=grant")];

#[tokio::test]
async fn an_address_that_is_no_demo_s_answers_nothing() -> io::Result<()> {
    let world = World::new("hosts")?;

    for host in
        ["localhost:54720", "127.0.0.1:54720", "a.b.localhost:54720", "shop-k3f9.localhost:1", "other.localhost:54720"]
    {
        let answer = world.ask("GET", "/", &[("host", host), VISIT[0], VISIT[1]], "").await?;

        assert_eq!(answer.head.status, StatusCode::NOT_FOUND, "{host}");
    }

    Ok(())
}

#[tokio::test]
async fn a_visit_without_a_grant_goes_to_the_journal_and_an_asset_goes_nowhere() -> io::Result<()> {
    let world = World::new("visit")?;
    let page = world.ask("GET", "/", &VISIT, "").await?;
    let asset = world.ask("GET", "/app.js", &[("sec-fetch-site", "same-origin")], "").await?;

    assert_eq!((page.head.status, page.header("location")), (StatusCode::SEE_OTHER, vec![LAUNCH]));
    assert_eq!((asset.head.status, asset.header("location")), (StatusCode::UNAUTHORIZED, vec![]));

    Ok(())
}

#[tokio::test]
async fn a_ticket_gives_the_cookie_once() -> io::Result<()> {
    let world = World::new("ticket")?;

    world.held.tickets.lock().unwrap_or_else(PoisonError::into_inner).push("abc123".to_owned());

    let first = world.ask("POST", "/_journal/open", &EXCHANGE, "ticket=abc123").await?;
    let again = world.ask("POST", "/_journal/open", &EXCHANGE, "ticket=abc123").await?;

    assert_eq!(first.header("location"), ["/"]);
    assert_eq!(first.header("set-cookie"), ["journal_demo=grant; Path=/; HttpOnly; SameSite=Lax"]);
    assert_eq!(again.header("location"), [format!("{LAUNCH}?again")]);
    assert!(again.header("set-cookie").is_empty());
    assert_eq!(
        world.held.asked.lock().unwrap_or_else(PoisonError::into_inner).first(),
        Some(&(ORIGIN.to_owned(), "http://localhost:54700".to_owned())),
    );

    Ok(())
}

#[tokio::test]
async fn a_ticket_from_anywhere_but_another_site_s_page_is_not_looked_at() -> io::Result<()> {
    let world = World::new("site")?;

    world.held.tickets.lock().unwrap_or_else(PoisonError::into_inner).push("abc123".to_owned());

    for (at, wrong) in [(0, "same-site"), (3, "text/plain")] {
        let mut headers = EXCHANGE;

        if let Some(header) = headers.get_mut(at) {
            header.1 = wrong;
        }

        let answer = world.ask("POST", "/_journal/open", &headers, "ticket=abc123").await?;

        assert_eq!(answer.header("location"), [format!("{LAUNCH}?failed=site")], "{wrong}");
    }

    for (at, wrong) in [(1, "cors"), (2, "iframe")] {
        let mut headers = EXCHANGE;

        if let Some(header) = headers.get_mut(at) {
            header.1 = wrong;
        }

        let answer = world.ask("POST", "/_journal/open", &headers, "ticket=abc123").await?;

        assert_eq!(answer.head.status, StatusCode::FORBIDDEN, "{wrong}");
    }

    let without_origin =
        world.ask("POST", "/_journal/open", EXCHANGE.get(..4).unwrap_or_default(), "ticket=abc123").await?;

    assert_eq!(without_origin.head.status, StatusCode::FORBIDDEN);
    assert_eq!(world.held.tickets.lock().unwrap_or_else(PoisonError::into_inner).len(), 1);

    Ok(())
}

#[tokio::test]
async fn a_browser_that_sends_the_journal_s_cookie_is_refused() -> io::Result<()> {
    let world = World::new("cookie")?;
    let headers = [("cookie", "journal_session=x; journal_demo=grant"), VISIT[0], VISIT[1]];
    let answer = world.ask("GET", "/", &headers, "").await?;

    assert_eq!(answer.header("location"), [format!("{LAUNCH}?failed=cookies")]);

    Ok(())
}

#[tokio::test]
async fn the_app_gets_the_request_without_credentials_and_answers_without_theirs() -> io::Result<()> {
    let world = World::new("pass")?;
    let headers = [
        INSIDE[0],
        ("cookie", "journal_demo=grant; XSRF-TOKEN=t"),
        ("authorization", "Bearer x"),
        ("x-forwarded-for", "1.2.3.4"),
    ];
    let answer = world.ask("GET", "/cart?x=1", &headers, "").await?;

    assert_eq!(answer.head.status, StatusCode::OK);
    assert!(answer.body.starts_with("GET /cart?x=1\n"));
    assert!(answer.body.contains("\ncookie: XSRF-TOKEN=t"));
    assert!(
        !answer.body.contains("journal_demo") && !answer.body.contains("Bearer") && !answer.body.contains("1.2.3.4")
    );
    assert_eq!(answer.header("set-cookie"), ["app=1"]);
    assert_eq!(answer.header("content-security-policy"), [demos::rules::POLICY]);

    Ok(())
}

#[tokio::test(start_paused = true)]
async fn a_stream_ends_once_the_session_is_gone() -> io::Result<()> {
    let world = World::new("stream")?;
    let mut request = Request::builder().uri("/stream").header("host", HOST);

    for (name, value) in INSIDE {
        request = request.header(name, value);
    }

    let request = request.body(Full::new(Bytes::new())).map_err(io::Error::other)?;
    let answered = Arc::clone(&world.proxy).answer(request).await.map_err(io::Error::other)?;
    let mut body = answered.into_body();
    let first = body.frame().await.and_then(Result::ok).and_then(|frame| frame.into_data().ok());

    assert_eq!(first, Some(Bytes::from_static(b"first")));

    world.held.signed_out.store(true, Ordering::SeqCst);

    let started = tokio::time::Instant::now();
    let ended = body.frame().await;

    assert!(matches!(ended, Some(Err(_))));
    assert!(started.elapsed() <= std::time::Duration::from_secs(16));
    assert!(world.open.lock().unwrap_or_else(PoisonError::into_inner).is_some());

    Ok(())
}

#[tokio::test]
async fn an_app_s_own_requests_for_the_exchange_ask_the_journal_nothing() -> io::Result<()> {
    let world = World::new("loop")?;
    let fetch = [("sec-fetch-site", "same-origin"), ("sec-fetch-mode", "cors"), ("sec-fetch-dest", "empty")];

    for method in ["GET", "POST"] {
        world.ask(method, "/_journal/open", &fetch, "").await?;
    }

    assert_eq!(world.held.questions.load(Ordering::SeqCst), 0);

    Ok(())
}

#[tokio::test]
async fn a_cookie_that_does_not_hold_is_asked_about_once() -> io::Result<()> {
    let world = World::new("no")?;
    let headers = [("sec-fetch-site", "same-origin"), ("cookie", "journal_demo=stale")];

    for _ in 0..3 {
        world.ask("GET", "/app.js", &headers, "").await?;
    }

    assert_eq!(world.held.questions.load(Ordering::SeqCst), 1);

    Ok(())
}

#[tokio::test]
async fn at_most_two_questions_wait_for_the_journal() -> io::Result<()> {
    let world = World::new("turns")?;
    let cookies = ["a", "b", "c", "d", "e"].map(|grant| format!("journal_demo={grant}"));
    let asks = cookies.iter().map(|cookie| {
        let headers = [("sec-fetch-site", "same-origin"), ("cookie", cookie.as_str())];
        let request =
            headers.iter().fold(Request::builder().uri("/a").header("host", HOST), |request, (name, value)| {
                request.header(*name, *value)
            });
        let proxy = Arc::clone(&world.proxy);
        let request = request.body(Full::new(Bytes::new()));

        tokio::spawn(async move {
            if let Ok(request) = request {
                let _ = proxy.answer(request).await;
            }
        })
    });

    for ask in asks.collect::<Vec<_>>() {
        ask.await.map_err(io::Error::other)?;
    }

    assert_eq!(world.held.questions.load(Ordering::SeqCst), 5);
    assert_eq!(world.held.most_waiting.load(Ordering::SeqCst), 2);

    Ok(())
}
