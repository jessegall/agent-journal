//! Answers the hooks around the tools of an agent, and the questions the journal has about a shell command.

mod answer;
pub mod card;
pub mod changes;
pub mod databases;
mod digest;
mod endings;
mod environment;
mod files_program;
mod given;
pub mod hook;
mod line_report;
mod lint;
mod pauses;
mod plain_line;
mod push;
pub mod reach;
mod read;
mod refused_commands;
pub mod reply;
mod requests;
mod run;
mod run_text;
mod shape_line;
mod shared;
pub mod shell_line;
mod subscription;
mod terminal_work;
pub mod tool;
mod waiting;
mod walk;
mod whole_line;
pub mod words;

use paths::places;
pub use paths::private;

#[cfg(test)]
extern crate self as hooks;

#[cfg(test)]
#[path = "../tests/common/mod.rs"]
mod test_support;

use laravel::Application;
use laravel::foundation::ApplicationBuilder;
use laravel::http::middleware::{LimitBody, Timeout};
use laravel::routing::Router;

/// The largest hook that is read, in megabytes: a hook carries what a tool printed.
const BODY_MEGABYTES: usize = 8;

/// The program with its routes and limits.
///
/// It trusts every host, as it makes no address from one: the front door passes on the address a user or an agent
/// reached the journal at, whichever that is. A hook that waits has a limit of its own, so the framework ends none.
pub fn configure() -> ApplicationBuilder {
    Application::configure()
        .with_config(databases::connect)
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

/// The addresses the program answers at.
fn routes(route: &mut Router) {
    route.post("/hooks/{provider}", answer::answer);
    route.post("/shell-segments/line", line_report::keep);
    route.post("/agent/mcp/v1", subscription::listen);
    route.get("/hooks/journal/terminal-work/{key}", terminal_work::revision);
    route.post("/read", read::read);
    route.post("/wrap", read::wrap);
    route.get("/files-program", files_program::give);
}
