//! What PHP asks the service, at a port of its own, and how Docker asks for its health.

use std::sync::Arc;

use laravel::container::Inject;
use laravel::foundation::ApplicationBuilder;
use laravel::http::middleware::LimitBody;
use laravel::http::{IntoResponse, Middleware, Next, Request, Response, StatusCode};
use laravel::routing::Router;
use laravel::{Application, OrAbort};
use serde::Serialize;
use tokio::net::TcpListener;
use wire::MachineId;

use crate::session::MOST_ORDER_REPLY_BYTES;
use crate::{Connections, HttpJournal, Hub, Secrets, State, answer_as_closed};

/// The largest state that is read, in megabytes: 50 machines and their lines are far below it.
const BODY_MEGABYTES: usize = 1;

/// Where the app writes the two secrets.
const SECRETS_FOLDER: &str = "/run/connections";

/// Where PHP answers this service, inside the network of the journal.
const USUAL_ADDRESS: &str = "http://journal-connections-relay:54717";

/// The port the front doors pass `/connect` on to.
const CONNECT_PORT: u16 = 54713;

/// What the machine answered, as PHP gets it: inside an answer of this service.
#[derive(Serialize)]
struct Said {
    status: u16,
}

/// What the addresses work with.
pub struct Held {
    hub: Arc<Hub>,
    secrets: Secrets,
}

/// The program as it was started, with the settings of the journal it runs in.
pub fn serve() -> ApplicationBuilder {
    let address = std::env::var("JOURNAL_APP_ADDRESS").unwrap_or_else(|_| USUAL_ADDRESS.to_owned());

    program(address, Secrets::in_folder(SECRETS_FOLDER), std::env::args().nth(1).as_deref())
}

/// The program over PHP at this address. Only when it serves, with no command or `serve`, does it ask PHP for its
/// state and open the port of the machines; a command such as `up` asks PHP nothing.
pub fn program(address: String, secrets: Secrets, command: Option<&str>) -> ApplicationBuilder {
    let hub = Arc::new(Hub::default());
    let service = Connections::new(hub.clone(), HttpJournal::new(address, secrets.clone()));
    let builder = configure(hub, secrets);

    if !matches!(command, None | Some("serve")) {
        return builder;
    }

    builder.booted(|_| async move {
        laravel::task::spawn(service.run());

        if let Ok(listener) = TcpListener::bind(("0.0.0.0", CONNECT_PORT)).await {
            laravel::task::spawn(answer_as_closed(listener));
        }
    })
}

/// The addresses of the service over this hub.
pub fn configure(hub: Arc<Hub>, secrets: Secrets) -> ApplicationBuilder {
    Application::configure()
        .with_services(move |app| {
            app.singleton(move |_| {
                let held = Held { hub: hub.clone(), secrets: secrets.clone() };

                async move { Ok(held) }
            });
        })
        .with_routing(|routing, _| {
            routing.routes(routes);
        })
        .with_commands(|commands, _| {
            commands.add::<service::Up>();
        })
        .with_middleware(|middleware, _| {
            middleware.trust_hosts(["*"]).append(LimitBody::megabytes(BODY_MEGABYTES)).append(SecretOfPhp);
        })
}

fn routes(route: &mut Router) {
    route.get("/up", health);
    route.put("/state", take_state);
    route.put("/machines/{machine}/yes", pass_yes);
}

/// Lets only PHP in, everywhere but at the health. The secret is checked before the body is read.
struct SecretOfPhp;

impl Middleware for SecretOfPhp {
    async fn handle(&self, request: Request, next: Next) -> laravel::Result<Response> {
        if request.path().trim_start_matches('/') != "up" {
            let held = laravel::container::resolve::<Held>().await?;
            let shown = request.bearer_token().unwrap_or_default().to_owned();

            held.secrets.is_of_php(&shown).await.then_some(()).or_abort(401)?;
        }

        Ok(next.run(request).await)
    }
}

/// Healthy once the state, the journal's key and the secrets are here: until then every door is closed.
async fn health(held: Inject<Held>) -> StatusCode {
    if held.hub.is_ready() && held.secrets.are_there().await { StatusCode::OK } else { StatusCode::SERVICE_UNAVAILABLE }
}

/// `PUT /state`. The journal's key never comes this way.
async fn take_state(held: Inject<Held>, request: Request) -> laravel::Result<StatusCode> {
    let state: State = serde_json::from_slice(request.content().or_abort(422)?).ok().or_abort(422)?;

    state.journal_key.is_none().then_some(()).or_abort(422)?;

    Ok(if held.hub.take(state) { StatusCode::NO_CONTENT } else { StatusCode::CONFLICT })
}

/// `PUT /machines/<machine>/yes`: the signed request goes on as it is, and the status of the machine comes back in the
/// answer.
async fn pass_yes(held: Inject<Held>, request: Request) -> laravel::Result<Response> {
    let machine = request.path().trim_start_matches('/').split('/').nth(1).map(str::to_owned).or_abort(404)?;
    let machine = MachineId::try_from(machine).ok().or_abort(404)?;
    let body = request.content().filter(|body| !body.is_empty()).or_abort(422)?.to_vec();

    (body.len() <= wire::Request::Yes.most_body_bytes()).then_some(()).or_abort(413)?;

    let reply = held.hub.order(&machine, wire::Request::Yes, body).await.or_abort(503)?;

    (reply.body.len() <= MOST_ORDER_REPLY_BYTES).then_some(()).or_abort(502)?;

    let said = serde_json::to_string(&Said { status: reply.status }).ok().or_abort(502)?;

    Ok(([("content-type", "application/json")], said).into_response())
}
