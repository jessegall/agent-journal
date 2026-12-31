//! What PHP asks the service, at a port of its own, and how Docker asks for its health.

use std::path::{Path, PathBuf};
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

use crate::folders::{Announced, MOST_QUESTION_BYTES};
use crate::programs::{Attempt, Check, upload};
use crate::session::MOST_ORDER_REPLY_BYTES;
use crate::{Connections, Folders, HttpJournal, Hub, Secrets, State, listen};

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
    /// Why a newer program was not taken; empty when nothing says.
    #[serde(skip_serializing_if = "String::is_empty")]
    reason: String,
}

/// What the addresses work with.
pub struct Held {
    hub: Arc<Hub>,
    folders: Arc<Folders>,
    secrets: Secrets,
    programs: PathBuf,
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
    let folders = Arc::new(Folders::default());
    let builder = configure_with_folders(hub, secrets, PathBuf::from("/data/programs"), folders.clone());

    if !matches!(command, None | Some("serve")) {
        return builder;
    }

    builder.booted(|_| async move {
        laravel::task::spawn(service.clone().run());

        if let Ok(listener) = TcpListener::bind(("0.0.0.0", CONNECT_PORT)).await {
            laravel::task::spawn(listen(listener, service, folders));
        }
    })
}

/// The addresses of the service over this hub.
pub fn configure(hub: Arc<Hub>, secrets: Secrets) -> ApplicationBuilder {
    configure_with_programs(hub, secrets, PathBuf::from("/data/programs"))
}

/// The service with an explicit directory for verified program releases.
pub fn configure_with_programs(hub: Arc<Hub>, secrets: Secrets, programs: PathBuf) -> ApplicationBuilder {
    configure_with_folders(hub, secrets, programs, Arc::default())
}

/// The service that also asks these folders on machines about their files.
pub fn configure_with_folders(
    hub: Arc<Hub>,
    secrets: Secrets,
    programs: PathBuf,
    folders: Arc<Folders>,
) -> ApplicationBuilder {
    Application::configure()
        .with_services(move |app| {
            app.singleton(move |_| {
                let held = Held {
                    hub: hub.clone(),
                    folders: folders.clone(),
                    secrets: secrets.clone(),
                    programs: programs.clone(),
                };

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
            middleware.trust_hosts(["*"]).append(SecretOfPhp).append(LimitBody::megabytes(64));
        })
}

fn routes(route: &mut Router) {
    route.get("/up", health);
    route.put("/state", take_state);
    route.put("/machines/{machine}/yes", pass_yes);
    route.put("/machines/{machine}/program", pass_program);
    route.put("/folders/{folder}", expect_folder);
    route.post("/folders/{folder}/ask", ask_folder);
    route.put("/programs/{version}/{file}", take_program_file);
    route.post("/programs/{version}/check", check_program);
    route.delete("/programs/{version}/stage", discard_program);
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

/// Healthy as soon as it answers. Its doors stay closed until the state, the journal's key and the secrets are here,
/// which is no fault of the service.
async fn health() -> StatusCode {
    StatusCode::OK
}

/// `PUT /state`. The journal's key never comes this way.
async fn take_state(held: Inject<Held>, request: Request) -> laravel::Result<StatusCode> {
    let body = request.content().or_abort(422)?;
    (body.len() <= BODY_MEGABYTES * 1024 * 1024).then_some(()).or_abort(413)?;
    let state: State = serde_json::from_slice(body).ok().or_abort(422)?;

    state.journal_key.is_none().then_some(()).or_abort(422)?;

    Ok(if held.hub.take(state) { StatusCode::NO_CONTENT } else { StatusCode::CONFLICT })
}

/// `PUT /machines/<machine>/yes`: the signed request goes on as it is, and the status of the machine comes back in the
/// answer.
async fn pass_yes(held: Inject<Held>, request: Request) -> laravel::Result<Response> {
    pass_on(held, request, wire::Request::Yes).await
}

/// `PUT /machines/<machine>/program`: the same for a newer program, whose refusal says why.
async fn pass_program(held: Inject<Held>, request: Request) -> laravel::Result<Response> {
    pass_on(held, request, wire::Request::Program).await
}

async fn pass_on(held: Inject<Held>, request: Request, asked: wire::Request) -> laravel::Result<Response> {
    let machine = request.path().trim_start_matches('/').split('/').nth(1).map(str::to_owned).or_abort(404)?;
    let machine = MachineId::try_from(machine).ok().or_abort(404)?;
    let body = request.content().filter(|body| !body.is_empty()).or_abort(422)?.to_vec();

    (body.len() <= asked.most_body_bytes()).then_some(()).or_abort(413)?;

    let reply = held.hub.order(&machine, asked, body).await.or_abort(503)?;

    (reply.body.len() <= MOST_ORDER_REPLY_BYTES).then_some(()).or_abort(502)?;

    let reason = String::from_utf8(reply.body).unwrap_or_default();
    let said = serde_json::to_string(&Said { status: reply.status, reason }).ok().or_abort(502)?;

    Ok(([("content-type", "application/json")], said).into_response())
}

/// `PUT /folders/<folder>`: the program that is started for this folder comes with a key of this digest.
async fn expect_folder(held: Inject<Held>, request: Request) -> laravel::Result<StatusCode> {
    let folder = request.route("folder").or_abort(404)?;
    let body = request.content().filter(|body| body.len() <= MOST_QUESTION_BYTES).or_abort(422)?;
    let announced: Announced = serde_json::from_slice(body).ok().or_abort(422)?;

    held.folders.expect(folder, announced.key).then_some(()).or_abort(503)?;

    Ok(StatusCode::NO_CONTENT)
}

/// `POST /folders/<folder>/ask`: the question goes to the program of the folder as it is, and its answer comes back.
async fn ask_folder(held: Inject<Held>, request: Request) -> laravel::Result<Response> {
    let folder = request.route("folder").or_abort(404)?;
    let body = request.content().filter(|body| !body.is_empty()).or_abort(422)?.to_vec();

    (body.len() <= MOST_QUESTION_BYTES).then_some(()).or_abort(413)?;

    let answer = held.folders.ask(folder, body).await.or_abort(503)?;

    Ok(([("content-type", "application/json")], answer).into_response())
}

fn program_address(path: &str) -> Option<(&str, &str)> {
    path.trim_start_matches('/').strip_prefix("programs/")?.split_once('/')
}

fn attempt(path: &Path, request: &Request) -> laravel::Result<Attempt> {
    let (version, _) = program_address(request.path()).or_abort(404)?;
    let transfer = request.header("journal-program-transfer").or_abort(422)?;
    Attempt::new(path, version, transfer).or_abort(422)
}

async fn take_program_file(held: Inject<Held>, request: Request) -> laravel::Result<StatusCode> {
    let (_, name) = program_address(request.path()).or_abort(404)?;
    let (name, limit) = upload(name).or_abort(404)?;
    let attempt = attempt(&held.programs, &request)?;
    let body = request.content().filter(|body| !body.is_empty()).or_abort(422)?;
    (body.len() <= limit).then_some(()).or_abort(413)?;
    attempt.put(&name, body).await.ok().or_abort(409)?;

    Ok(StatusCode::NO_CONTENT)
}

async fn check_program(held: Inject<Held>, request: Request) -> laravel::Result<Response> {
    let attempt = attempt(&held.programs, &request)?;
    let body = request.content().filter(|body| body.len() <= 1024).or_abort(422)?;
    let check: Check = serde_json::from_slice(body).ok().or_abort(422)?;
    if let Err(reason) = attempt.finish(&check.digest).await {
        let body = serde_json::json!({ "reason": reason.to_string() }).to_string();
        return Ok((StatusCode::UNPROCESSABLE_ENTITY, [("content-type", "application/json")], body).into_response());
    }

    Ok(StatusCode::OK.into_response())
}

async fn discard_program(held: Inject<Held>, request: Request) -> laravel::Result<StatusCode> {
    let attempt = attempt(&held.programs, &request)?;
    attempt.discard().await;

    Ok(StatusCode::NO_CONTENT)
}
