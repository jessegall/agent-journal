//! Lets a report in only with the key of a run, before anything of the report itself is read.

use laravel::OrAbort;
use laravel::http::{Middleware, Next, Request, Response};

use crate::record::{PATH, PLACE};

/// Gives a request a seat for its report once PHP knows its key, so a stranger fills neither the room nor the memory.
pub struct Entrance;

impl Middleware for Entrance {
    async fn handle(&self, request: Request, next: Next) -> laravel::Result<Response> {
        request.bearer_token().or_abort(401)?;
        service::confirm_key(&request, PATH).await?;

        let _seat = PLACE.take_seat()?;

        Ok(next.run(request).await)
    }
}
