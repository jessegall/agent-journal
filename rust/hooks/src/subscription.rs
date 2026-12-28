//! The line a driver keeps open to read the tools of the journal again once they changed.
//!
//! Only its opening is sent over it, and a sign of life now and then. It ends when the program stops for an update: the
//! driver then connects anew and reads the tools of the new version. An answer that ends at once would have it come back
//! right away, each time with a request for all tools.

use laravel::OrAbort;
use laravel::http::sse::{Event, EventStream};
use laravel::http::{Json, Request};
use serde::Deserialize;
use serde_json::{Value, json};

use crate::run::open_run_of;

/// The field that names the subscription a message belongs to.
const SUBSCRIPTION_ID: &str = "io.modelcontextprotocol/subscriptionId";

/// What a driver asks: the id of its request, which names the subscription.
#[derive(Deserialize)]
struct Asked {
    id: Value,
}

/// Opens the line for the run of an agent, and keeps it open.
pub async fn listen(request: Request) -> laravel::Result<EventStream> {
    let asked: Asked = serde_json::from_slice(request.content().or_abort(400)?).ok().or_abort(400)?;
    let token = request.bearer_token().or_abort(401)?;

    open_run_of(token).await?.or_abort(401)?;

    let opening = Event::message(Json(json!({
        "jsonrpc": "2.0",
        "method": "notifications/subscriptions/acknowledged",
        "params": {
            "_meta": { SUBSCRIPTION_ID: asked.id },
            "notifications": { "toolsListChanged": true },
        },
    })));

    let line = EventStream::channel(async move |line| {
        line.send(opening).await?;
        line.closed().await;

        Ok(())
    });

    Ok(line.without_end_event())
}
