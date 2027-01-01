//! Answers one request at a demo's address: it lets in who holds a grant, and passes the request on to the run's app.

use std::collections::HashMap;
use std::convert::Infallible;
use std::io;
use std::sync::{Arc, Mutex, PoisonError};
use std::time::Duration;

use bytes::Bytes;
use http::header::{self, HeaderMap, HeaderValue};
use http::{Method, Request, Response, StatusCode};
use http_body_util::{BodyExt, Empty, Limited};
use hyper::body::Body as HttpBody;
use hyper::client::conn::http1;
use hyper_util::rt::TokioIo;
use tokio::net::UnixStream;
use tokio::sync::Semaphore;
use tokio::time::{Instant, interval_at, timeout};

use crate::body::{Body, BoxError, Held, Watched};
use crate::journal::{Arrival, Away, Journal, Standing};
use crate::rules::{self, COOKIE, Refusal};

/// How long an answer of the journal is taken as it stands, a no as long as a yes.
pub const GRANT_SECONDS: u64 = 10;

/// How often a stream that stays open asks whether its grant holds, so it ends within 15 seconds.
pub(crate) const CHECK_SECONDS: u64 = 5;

/// How often a use of a run is told to the journal at most.
const USE_GAP_SECONDS: u64 = 15;

/// How many questions wait for the journal at once.
const QUESTIONS_AT_ONCE: usize = 2;

/// How long the form of a ticket may take to arrive.
const FORM_PATIENCE: Duration = Duration::from_secs(10);

/// How often a stream that stays open says it is used.
const USE_SECONDS: u64 = 60;

/// How long the app may take to take a connection.
const CONNECT_PATIENCE: Duration = Duration::from_secs(5);

/// The most bytes a ticket's form holds.
const LONGEST_FORM: usize = 4 * 1024;

/// The most grants and demos remembered at once.
const MOST_REMEMBERED: usize = 4096;

/// What the proxy remembers: what the journal answered a moment ago, and when each demo was last said to be used.
#[derive(Default)]
struct Memory {
    standings: HashMap<(String, Option<String>), (Standing, Instant)>,
    used: HashMap<String, (Instant, bool)>,
}

/// The proxy of the demos, on its one port.
pub struct Proxy<J> {
    journal: J,
    port: u16,
    memory: Mutex<Memory>,
    questions: Semaphore,
}

impl<J: Journal> Proxy<J> {
    /// A proxy that asks this journal, on the port demos are addressed at.
    pub fn new(journal: J, port: u16) -> Arc<Self> {
        Arc::new(Self { journal, port, memory: Mutex::default(), questions: Semaphore::new(QUESTIONS_AT_ONCE) })
    }

    /// The answer to one request.
    pub async fn answer<B>(self: Arc<Self>, request: Request<B>) -> Result<Response<Body>, Infallible>
    where
        B: HttpBody<Data = Bytes> + Send + 'static,
        B::Error: Into<BoxError>,
    {
        Ok(self.route(request).await)
    }

    async fn route<B>(self: Arc<Self>, request: Request<B>) -> Response<Body>
    where
        B: HttpBody<Data = Bytes> + Send + 'static,
        B::Error: Into<BoxError>,
    {
        let Some(host) = self.demo_host(request.headers()) else {
            return empty(StatusCode::NOT_FOUND);
        };
        let origin = format!("http://{host}");
        let path = request.uri().path();

        if path == "/_journal/open" {
            return self.open(&origin, request).await;
        }

        if path == "/_journal/check" && request.method() == Method::GET {
            return empty(StatusCode::NO_CONTENT);
        }

        if path.starts_with("/_journal/") {
            return empty(StatusCode::NOT_FOUND);
        }

        if let Err(refusal) = rules::guard(request.method(), request.headers(), &origin) {
            return refused(refusal);
        }

        let grant = match rules::grant_of(request.headers()) {
            Ok(grant) => grant,
            Err(refusal) => return refused(refusal),
        };
        let is_visit = rules::is_page_visit(request.method(), request.headers());
        let standing = match self.standing(&origin, grant.as_deref()).await {
            Ok(standing) => standing,
            Err(Away) => return empty(StatusCode::SERVICE_UNAVAILABLE),
        };
        let Some(launch) = standing.launch.clone() else {
            return empty(StatusCode::NOT_FOUND);
        };

        if sends_cookie_of_journal(request.headers(), &standing.cookies) {
            return if is_visit { to(&format!("{launch}?failed=cookies")) } else { empty(StatusCode::FORBIDDEN) };
        }

        let (Some(grant), Some(socket)) = (grant, standing.socket.clone()) else {
            return if is_visit { to(&launch) } else { empty(StatusCode::UNAUTHORIZED) };
        };
        let visit = Held { origin, grant };

        match self.pass_on(visit, standing, socket, request).await {
            Ok(response) => response,
            Err(Away) if is_visit => to(&launch),
            Err(Away) => empty(StatusCode::BAD_GATEWAY),
        }
    }

    /// The exchange of a ticket for the cookie of the demo's address.
    async fn open<B>(&self, origin: &str, request: Request<B>) -> Response<Body>
    where
        B: HttpBody<Data = Bytes> + Send + 'static,
        B::Error: Into<BoxError>,
    {
        if request.method() != Method::POST {
            return empty(StatusCode::METHOD_NOT_ALLOWED);
        }

        let headers = request.headers();

        // A request the app's own script makes says it is no page visit, and is refused before anything is asked.
        if is_other_than(headers, "sec-fetch-mode", "navigate") || is_other_than(headers, "sec-fetch-dest", "document")
        {
            return empty(StatusCode::FORBIDDEN);
        }

        let arrived = rules::is(headers, "sec-fetch-site", "cross-site")
            && rules::is(headers, "sec-fetch-mode", "navigate")
            && rules::is(headers, "sec-fetch-dest", "document")
            && rules::is(headers, "content-type", "application/x-www-form-urlencoded");
        let sender = headers.get(header::ORIGIN).and_then(|value| value.to_str().ok()).map(str::to_owned);

        if arrived && sender.is_none() {
            return empty(StatusCode::FORBIDDEN);
        }

        let Ok(standing) = self.standing(origin, None).await else {
            return empty(StatusCode::SERVICE_UNAVAILABLE);
        };
        let Some(launch) = standing.launch else {
            return empty(StatusCode::NOT_FOUND);
        };
        let Some(sender) = sender.filter(|_| arrived) else {
            return to(&format!("{launch}?failed=site"));
        };
        let form = timeout(FORM_PATIENCE, Limited::new(request.into_body(), LONGEST_FORM).collect()).await;
        let Ok(Ok(form)) = form else {
            return empty(StatusCode::PAYLOAD_TOO_LARGE);
        };
        let form = form.to_bytes();
        let Some(ticket) = ticket_of(&form) else {
            return empty(StatusCode::FORBIDDEN);
        };

        match self.journal.open(&Arrival { ticket, host: origin, origin: &sender }).await {
            Ok(Some(grant)) => granted(&grant),
            Ok(None) => to(&format!("{launch}?again")),
            Err(Away) => empty(StatusCode::SERVICE_UNAVAILABLE),
        }
    }

    /// Passes the request to the run's app, and its answer back while the grant holds.
    async fn pass_on<B>(
        self: Arc<Self>,
        visit: Held,
        standing: Standing,
        socket: String,
        request: Request<B>,
    ) -> Result<Response<Body>, Away>
    where
        B: HttpBody<Data = Bytes> + Send + 'static,
        B::Error: Into<BoxError>,
    {
        let stream = timeout(CONNECT_PATIENCE, UnixStream::connect(&socket)).await.map_err(|_| Away)?;
        let stream = stream.map_err(|_| Away)?;
        let (mut sender, connection) = http1::handshake(TokioIo::new(stream)).await.map_err(|_| Away)?;
        let connection = tokio::spawn(connection);
        let (parts, body) = request.into_parts();
        let target = parts.uri.path_and_query().map_or("/", http::uri::PathAndQuery::as_str).to_owned();
        let mut sent = Request::new(body.map_err(Into::into).boxed_unsync());

        *sent.method_mut() = parts.method;
        *sent.uri_mut() = target.parse().map_err(|_| Away)?;
        *sent.headers_mut() = rules::headers_for_app(&parts.headers);

        let mut ticker = interval_at(Instant::now() + seconds(CHECK_SECONDS), seconds(CHECK_SECONDS));
        let answered = sender.send_request(sent);

        tokio::pin!(answered);

        let answer = loop {
            tokio::select! {
                answer = &mut answered => break answer.map_err(|_| Away)?,
                _ = ticker.tick() => if !self.holds(&visit, &standing).await {
                    connection.abort();

                    return Err(Away);
                },
            }
        };

        let (mut head, body) = answer.into_parts();

        head.headers = rules::headers_for_browser(&head.headers, &visit.origin, &parts.uri);

        let body = Watched::body(body, connection, self, visit, standing);

        Ok(Response::from_parts(head, body))
    }

    /// Whether the grant still reaches the same run of the same demo.
    pub(crate) async fn holds(&self, visit: &Held, standing: &Standing) -> bool {
        self.standing(&visit.origin, Some(&visit.grant))
            .await
            .is_ok_and(|now| now.socket.is_some() && now.run == standing.run && now.demo == standing.demo)
    }

    /// What the grant allows, as the journal said at most the grant's time ago.
    async fn standing(&self, origin: &str, grant: Option<&str>) -> Result<Standing, Away> {
        let key = (origin.to_owned(), grant.map(str::to_owned));

        if let Some(standing) = self.remembered(&key) {
            return Ok(standing);
        }

        let _turn = self.questions.acquire().await.map_err(|_| Away)?;

        // The same question may have been answered while this one waited its turn.
        if let Some(standing) = self.remembered(&key) {
            return Ok(standing);
        }

        let asked = Instant::now();
        let standing = self.journal.standing(origin, grant).await?;
        let mut memory = self.memory();

        if memory.standings.len() >= MOST_REMEMBERED {
            memory.standings.retain(|_, (_, since)| since.elapsed() < seconds(GRANT_SECONDS));
        }

        if memory.standings.len() < MOST_REMEMBERED {
            memory.standings.insert(key, (standing.clone(), asked));
        }

        Ok(standing)
    }

    fn remembered(&self, key: &(String, Option<String>)) -> Option<Standing> {
        self.memory()
            .standings
            .get(key)
            .filter(|(_, since)| since.elapsed() < seconds(GRANT_SECONDS))
            .map(|(standing, _)| standing.clone())
    }

    /// Says the run was used, at most once in the grant's time, and once more for what came within that time.
    pub(crate) fn note_use(self: &Arc<Self>, demo: String, run: u64) {
        let now = Instant::now();
        let wait = {
            let mut memory = self.memory();

            if memory.used.len() >= MOST_REMEMBERED {
                memory.used.retain(|_, (last, _)| last.elapsed() < seconds(USE_SECONDS));
            }

            match memory.used.get_mut(&demo) {
                Some((last, waiting)) if now.duration_since(*last) < seconds(USE_GAP_SECONDS) => {
                    if *waiting {
                        return;
                    }

                    *waiting = true;

                    (*last + seconds(USE_GAP_SECONDS)).duration_since(now)
                }
                _ => {
                    memory.used.insert(demo.clone(), (now, false));

                    Duration::ZERO
                }
            }
        };
        let proxy = Arc::clone(self);

        tokio::spawn(async move {
            if !wait.is_zero() {
                tokio::time::sleep(wait).await;
                proxy.memory().used.insert(demo.clone(), (Instant::now(), false));
            }

            // A use the journal did not hear is told again by the next request.
            let _ = proxy.journal.used(&demo, run).await;
        });
    }

    fn memory(&self) -> std::sync::MutexGuard<'_, Memory> {
        self.memory.lock().unwrap_or_else(PoisonError::into_inner)
    }

    /// The request's host when it names a demo at this port, such as `shop-k3f9.localhost:54720`.
    fn demo_host(&self, headers: &HeaderMap) -> Option<String> {
        let mut hosts = headers.get_all(header::HOST).iter();
        let host = hosts.next()?.to_str().ok()?.to_ascii_lowercase();

        if hosts.next().is_some() {
            return None;
        }

        let label = host.strip_suffix(&format!(".localhost:{}", self.port))?;
        let named = !label.is_empty()
            && label.len() <= 63
            && label.bytes().all(|byte| byte.is_ascii_lowercase() || byte.is_ascii_digit() || byte == b'-');

        named.then_some(host)
    }
}

/// How often a stream says it is used, counted in check ticks.
pub(crate) const TICKS_PER_USE: u64 = USE_SECONDS / CHECK_SECONDS;

/// That many seconds.
pub(crate) fn seconds(count: u64) -> Duration {
    Duration::from_secs(count)
}

/// Whether the header is there and says something else.
fn is_other_than(headers: &HeaderMap, name: &str, value: &str) -> bool {
    headers.contains_key(name) && !rules::is(headers, name, value)
}

/// Whether the browser sends one of the journal's own cookies here.
fn sends_cookie_of_journal(headers: &HeaderMap, journal: &[String]) -> bool {
    headers
        .get_all(header::COOKIE)
        .iter()
        .filter_map(|value| value.to_str().ok())
        .flat_map(|value| value.split(';'))
        .filter_map(|cookie| cookie.split_once('='))
        .any(|(name, _)| journal.iter().any(|own| own == name.trim()))
}

/// The ticket of the form; none when the form holds anything else.
fn ticket_of(form: &[u8]) -> Option<&str> {
    let ticket = std::str::from_utf8(form).ok()?.strip_prefix("ticket=")?;
    let token = !ticket.is_empty() && ticket.len() <= 128 && ticket.bytes().all(|byte| byte.is_ascii_alphanumeric());

    token.then_some(ticket)
}

/// The demo's address with the cookie of the grant, on a clean address.
fn granted(grant: &str) -> Response<Body> {
    let mut response = to("/");

    if let Ok(value) = HeaderValue::from_str(&format!("{COOKIE}={grant}; Path=/; HttpOnly; SameSite=Lax")) {
        response.headers_mut().insert(header::SET_COOKIE, value);
    }

    response
}

/// Sends the browser on, with a read.
fn to(location: &str) -> Response<Body> {
    let mut response = empty(StatusCode::SEE_OTHER);

    match HeaderValue::from_str(location) {
        Ok(value) => response.headers_mut().insert(header::LOCATION, value),
        Err(_) => return empty(StatusCode::BAD_GATEWAY),
    };

    response
}

/// An answer of the proxy itself, which holds no words.
fn empty(status: StatusCode) -> Response<Body> {
    let mut response = Response::new(Empty::<Bytes>::new().map_err(|never| match never {}).boxed_unsync());

    *response.status_mut() = status;
    rules::add_fixed(response.headers_mut());

    response
}

fn refused(refusal: Refusal) -> Response<Body> {
    empty(match refusal {
        Refusal::DoubledCookie => StatusCode::BAD_REQUEST,
        Refusal::NotSameOrigin | Refusal::WrongOrigin => StatusCode::FORBIDDEN,
    })
}

/// The fault a stream ends with once its grant no longer holds.
pub(crate) fn gone() -> io::Error {
    io::Error::from(io::ErrorKind::ConnectionAborted)
}
