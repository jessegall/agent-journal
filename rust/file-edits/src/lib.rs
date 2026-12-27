//! Works out which lines of a file an agent changed, one report at a time for all agents.

mod entrance;
pub mod lines;
pub mod place;
mod record;
pub mod report;

use laravel::Application;
use laravel::foundation::ApplicationBuilder;
use laravel::http::middleware::{LimitBody, Timeout};
use laravel::routing::Router;

/// The largest report that is read, in megabytes: just over what the scan puts in one.
const BODY_MEGABYTES: usize = 9;

/// The program with its routes and limits.
///
/// It trusts every host, as it makes no address from one. A report that waits for its turn has a limit of its own, so the
/// framework ends none.
pub fn configure() -> ApplicationBuilder {
    Application::configure()
        .with_routing(|routing, _| {
            routing.routes(routes).health("/up");
        })
        .with_commands(|commands, _| {
            commands.add::<service::Up>();
        })
        .with_middleware(|middleware, _| {
            middleware.trust_hosts(["*"]).append(LimitBody::megabytes(BODY_MEGABYTES)).append(Timeout::none());
        })
}

/// The address the program answers at.
fn routes(route: &mut Router) {
    route.post("/file-edits", record::record).middleware(entrance::Entrance);
}
