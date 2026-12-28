//! The answer to a hook around a tool.
//!
//! It is given here when all it needs lies ready: the agent has a card that holds now, and PHP has handled every tool
//! before this one. In every other case the hook goes to PHP, which answers it as it always did.

use std::collections::{BTreeSet, HashMap};
use std::sync::{Mutex, PoisonError};
use std::time::{Duration, SystemTime, UNIX_EPOCH};

use laravel::http::{IntoResponse, Json, Request, Response as HttpResponse};
use laravel::{OrAbort, crypt, db, str, task};
use serde::{Deserialize, Serialize};
use serde_json::{Value, json};
use shell::Dialect;

use crate::card::{Card, Decision, Findings, Response};
use crate::digest::hash_of;
use crate::given::{take_back, without_given};
use crate::hook::{Event, Hook, Program};
use crate::reply::Reply;
use crate::shell_line::{LineAnswer, RULES, Running, RunningLine, answer_to, answer_to_process, learned_shapes};
use crate::tool::ToolType;
use crate::waiting::{MOST_ATTEMPTS, until_handled};
use crate::whole_line::WholeLine;

/// The name the hook script gives each sending of a hook, the same when it sends it again.
const KEY_HEADER: &str = "journal-hook-key";

/// The header in which the hook script says what the hook is about, such as PreToolUse.
const MOMENT_HEADER: &str = "journal-hook-event";

/// The header in which the front door says when a hook came in (App\Http\Middleware\HookTimeRecorder).
const DOOR_HEADER: &str = "journal-came-at";

/// How Claude calls an agent that may do everything.
const UNRESTRICTED_MODE: &str = "bypassPermissions";

/// How long the signal that a hook waits is held back, so one signal does for all that come in meanwhile.
const SIGNAL_DELAY: Duration = Duration::from_millis(2);

/// The agents whose hooks the next signal names.
static TO_SIGNAL: Mutex<BTreeSet<String>> = Mutex::new(BTreeSet::new());

/// The run of an agent whose program sent the hook, with the card of that agent as it stood then.
#[derive(Debug, db::FromRow)]
struct Run {
    id: String,
    actor_id: String,
    working_folder: Option<String>,
    #[db(json)]
    card: Option<Value>,
}

/// The card of an agent as PHP wrote it.
#[derive(Debug, db::FromRow)]
struct Prepared {
    #[db(json)]
    card: Value,
}

/// The answer a sending of a hook got before.
#[derive(Debug, db::FromRow)]
struct Receipt {
    digest: String,
    response: String,
}

/// A response as PHP stores it (App\Engine\Drivers\HookResponse::toValues).
#[derive(Debug, Deserialize, Serialize)]
#[serde(rename_all = "camelCase")]
struct StoredResponse {
    decision: Decision,
    reason: Option<String>,
    shell_command: Option<String>,
    context: Option<String>,
    #[serde(default)]
    follows: Vec<String>,
}

/// Why PHP answers a hook.
#[derive(Clone, Copy, Debug)]
enum LeftToPhp {
    /// The program or its token says nothing here.
    UnknownRun,
    /// The agent has no card that holds now.
    NoCard,
    /// The hook is about something else than a tool, or cannot be read.
    Unreadable,
    /// The tool is of an agent the program runs itself.
    OfNative,
    /// The same name was given to another hook before.
    ReusedKey,
    /// A state has to see the tool itself, or its shell line is not wholly clear.
    ForStates,
    /// PHP may not be done with the tools before it, so a refusal waits for that first.
    Behind,
}

/// What a refusal does while PHP may still be busy with what the agent did before, which can change it. A tool that may
/// go on never asks for it.
#[derive(Clone, Copy, Debug, Eq, PartialEq)]
enum Refusal {
    /// It is looked at once more, after asking whether PHP is done.
    Unsure,
    /// It holds when PHP is done.
    WhenHandled,
    /// It holds: PHP took too long.
    Final,
}

/// The reply that lay ready, or why PHP gives it.
type Ready = Result<Reply, LeftToPhp>;

/// One sending of a hook.
struct Sending<'request> {
    program: Program,
    event: Event,
    body: &'request [u8],
    line: Option<LineAnswer>,
    /// The shell line as PHP gets it, so PHP never has to read it again.
    whole_line: Option<WholeLine>,
    key: Option<&'request str>,
    digest: String,
    came_at: u64,
}

/// Answers the hook in the request.
pub async fn answer(request: Request) -> laravel::Result<HttpResponse> {
    let body = request.content().or_abort(400)?;
    let provider = request.route("provider").or_abort(404)?;

    match ready_answer(&request, provider, body).await {
        Ok(Ok(reply)) => return Ok(Json(reply).into_response()),
        Ok(Err(reason)) => tracing::info!(?reason, event = request.header(MOMENT_HEADER), "PHP answers a hook."),
        // PHP can always answer, also a hook that was saved here already: it finds the receipt.
        Err(fault) => tracing::error!(%fault, "A hook could not be answered here and goes to PHP."),
    }

    service::pass_on(&request, &format!("hooks/{provider}"), body).await
}

/// The reply that lies ready.
async fn ready_answer(request: &Request, provider: &str, body: &[u8]) -> laravel::Result<Ready> {
    let (Some(program), Some(token)) = (Program::named(provider), request.bearer_token()) else {
        return Ok(Err(LeftToPhp::UnknownRun));
    };
    let Some(run) = run_of(&hash_of(token.as_bytes())).await? else {
        return Ok(Err(LeftToPhp::UnknownRun));
    };
    // Which tools of the journal run something outside it stands on the card; a line is that of the program's own shell.
    let Some(hook) = Hook::read(program, body, None, &HashMap::new()) else {
        return Ok(Err(LeftToPhp::Unreadable));
    };
    let sending = Sending {
        program,
        event: hook.event,
        body,
        line: line_of(&hook).await?,
        whole_line: whole_line_of(&hook).await?,
        key: request.header(KEY_HEADER),
        digest: hash_of(body),
        came_at: came_at(request),
    };

    let mut refusal = Refusal::Unsure;

    loop {
        let ready = sending.answer_for(&run, refusal).await?;

        if !matches!(ready, Err(LeftToPhp::Behind)) {
            return Ok(ready);
        }

        // While PHP handles what the agent did before, a refusal may still change. When that takes too long the rules as
        // they stand decide: PHP has too much to do then, and gets nothing more.
        refusal = if refusal == Refusal::Unsure || until_handled(&run.actor_id).await {
            Refusal::WhenHandled
        } else {
            Refusal::Final
        };
    }
}

/// What becomes of the shell line in the hook; none without one, or when PHP has to look at it.
async fn line_of(hook: &Hook) -> laravel::Result<Option<LineAnswer>> {
    if hook.event == Event::ToolRequested && hook.tool.sort == ToolType::Journal {
        let Some(command) = hook.tool.input.get("command").and_then(Value::as_str) else {
            return Ok(Some(LineAnswer::default()));
        };

        return Ok(answer_to_process(command, learned_shapes().await?.as_ref()));
    }

    let Some(command) = hook.command() else {
        return Ok(None);
    };

    // A line that is done was answered before it ran.
    if hook.event == Event::ToolFinished {
        return Ok(Some(LineAnswer::default()));
    }

    let running = Running {
        takes_rewritten_lines: hook.program == Program::Claude,
        // Claude answers a line with the files it changed.
        follows_in: hook.payload.get("cwd").and_then(Value::as_str).filter(|_| hook.program != Program::Claude),
        is_unrestricted: hook.payload.get("permission_mode").and_then(Value::as_str) == Some(UNRESTRICTED_MODE),
    };

    Ok(answer_to(command, learned_shapes().await?.as_ref(), running))
}

/// The shell line in the hook with everything it does; none without one.
async fn whole_line_of(hook: &Hook) -> laravel::Result<Option<WholeLine>> {
    let (Some(command), Some(rules)) = (hook.command(), RULES.as_ref()) else {
        return Ok(None);
    };

    Ok(Some(WholeLine::read(rules, command, Dialect::Bash, learned_shapes().await?.as_ref())))
}

/// The open run the token belongs to, its newest when an earlier one had the same, with the card that holds now.
async fn run_of(token_hash: &str) -> laravel::Result<Option<Run>> {
    let run = db::query!(
        "SELECT run.id::text, run.actor_id::text, run.working_folder, prepared.card
        FROM driver_runs AS run
        LEFT JOIN tool_cards AS prepared ON prepared.actor_id = run.actor_id AND NOT prepared.is_stale
        WHERE NOT run.is_ended AND (run.token_hash = {token_hash} OR run.reused_token_hash = {token_hash})
        ORDER BY run.created_at DESC, run.id DESC LIMIT 1"
    )
    .select_one_as()
    .await?;

    Ok(run)
}

impl Sending<'_> {
    /// Answers for the run, and writes down what PHP has to handle, in one write and without a lock: the card is only
    /// read, and PHP writes it together with letting go of the tools it handled.
    async fn answer_for(&self, run: &Run, refusal: Refusal) -> laravel::Result<Ready> {
        // Asked before the card is read, so a card read after it holds all PHP was done with.
        let may_change = match refusal {
            Refusal::Unsure => true,
            Refusal::WhenHandled => is_behind(run).await?,
            Refusal::Final => false,
        };
        // The card came with the run, and is read again once PHP handled more.
        let prepared = if refusal == Refusal::Unsure { run.card.clone() } else { newest_card_of(run).await? };
        let card = match prepared.and_then(|prepared| card_in(prepared, run)) {
            Some(card) => card,
            // The end of a tool is never refused and brings no text, so it needs no rules.
            None if self.event == Event::ToolFinished => Card::default(),
            None => return Ok(Err(LeftToPhp::NoCard)),
        };
        let root = run.working_folder.as_deref();
        let Some(hook) = Hook::read(self.program, self.body, root, &card.journal_tool_types) else {
            return Ok(Err(LeftToPhp::Unreadable));
        };

        if hook.is_of_native() {
            return Ok(Err(LeftToPhp::OfNative));
        }

        let refused_paths = self.refused_paths(run, &hook, &card).await?;
        let findings = Findings { line: self.line.as_ref(), refused_paths: refused_paths.as_deref() };
        // After a tool nobody waits for a word of the journal: what its states say comes with the next tool.
        let response = match hook.event {
            Event::ToolFinished => Some(Response::default()),
            _ => card.response_to(&hook.tool, hook.event, findings),
        };
        let Some(response) = response else {
            return Ok(Err(LeftToPhp::ForStates));
        };

        // A tool the card lets through goes on at once: only a refusal may still change.
        if hook.event == Event::ToolRequested && may_change && response.decision >= Decision::Deny {
            // One that is sent again got its answer before, and waits for nothing.
            let earlier = self.earlier_reply(run, &hook, &card).await?;

            return Ok(earlier.unwrap_or(Err(LeftToPhp::Behind)));
        }

        // The end of a tool brings no text, so it says nothing about what still stands on the card.
        let response = match hook.event {
            Event::ToolFinished => response,
            _ => without_given(&run.id, response),
        };
        let line = self.running_line().filter(|_| response.decision < Decision::Deny);

        if !self.is_new(run, &hook, &response, line).await? {
            take_back(&run.id, &response);

            let earlier = self.earlier_reply(run, &hook, &card).await?;

            return Ok(earlier.unwrap_or(Err(LeftToPhp::ReusedKey)));
        }

        let reply = Reply::to(&hook, &response, line.and_then(|line| line.source.as_deref()));
        let reply = if card.shows_lines { reply.shown_to_user(&hook, &response) } else { reply };

        Ok(Ok(reply.following(line.map(|line| line.follows.clone()).unwrap_or_default())))
    }

    /// The paths outside the folder of the agent for which the tool is refused, empty for one that may run; none when it
    /// cannot be told what the tool reaches.
    async fn refused_paths(&self, run: &Run, hook: &Hook, card: &Card) -> laravel::Result<Option<Vec<String>>> {
        let Some(reach) = card.reach_for(&hook.tool).filter(|_| hook.event == Event::ToolRequested) else {
            return Ok(Some(Vec::new()));
        };
        let is_read_only = self.running_line().is_some_and(|line| line.is_read_only);
        let Some(mut outside) = reach.outside_of(&hook.tool, is_read_only) else {
            return Ok(None);
        };

        for (name, output_run) in std::mem::take(&mut outside.outputs) {
            if !is_run_of(&output_run, &run.actor_id).await? {
                outside.named.push(name);
            }
        }

        Ok(Some(if reach.refuses(&outside) { outside.named } else { Vec::new() }))
    }

    /// The line as it runs; none for a tool without a line.
    fn running_line(&self) -> Option<&RunningLine> {
        self.line.as_ref().map(|line| &line.running)
    }

    /// What this hook got when it was sent before; none when it was not.
    async fn earlier_reply(&self, run: &Run, hook: &Hook, card: &Card) -> laravel::Result<Option<Ready>> {
        let (Some(key), run_id) = (self.key, &run.id) else {
            return Ok(None);
        };
        let receipt: Option<Receipt> =
            db::query!("SELECT digest, response FROM hook_receipts WHERE run_id = {run_id} AND request_key = {key}")
                .select_one_as()
                .await?;
        let Some(receipt) = receipt else {
            return Ok(None);
        };

        if receipt.digest != self.digest {
            return Ok(Some(Err(LeftToPhp::ReusedKey)));
        }

        let stored: StoredResponse = serde_json::from_str(&crypt::decrypt_string(&receipt.response)?)?;
        let response = Response {
            decision: stored.decision,
            reason: stored.reason,
            lines: stored.context.into_iter().collect(),
            text_keys: Vec::new(),
        };
        let reply = Reply::to(hook, &response, stored.shell_command.as_deref());
        let reply = if card.shows_lines { reply.shown_to_user(hook, &response) } else { reply };

        Ok(Some(Ok(reply.following(stored.follows))))
    }

    /// Writes down the hook with its response for PHP to handle, and the response for when the hook is sent again; all in
    /// one statement. Says whether the hook is new: one that was written down before stays as it is.
    async fn is_new(
        &self,
        run: &Run,
        hook: &Hook,
        response: &Response,
        line: Option<&RunningLine>,
    ) -> laravel::Result<bool> {
        let hook_id = str::ulid().to_string();
        let (run_id, actor_id) = (&run.id, &run.actor_id);
        let stored = serde_json::to_value(StoredResponse::of(response, line))?;
        let event = self.event_of(hook, response, &stored, line);
        let payload = crypt::encrypt_string(&event.to_string())?;

        let Some(key) = self.key else {
            db::query!(
                "INSERT INTO hook_events (hook_id, run_id, actor_id, payload, created_at)
                VALUES ({hook_id}, {run_id}, {actor_id}, {payload}, now())"
            )
            .insert()
            .await?;

            signal_waiting(actor_id);

            return Ok(true);
        };

        let digest = &self.digest;
        let answer = crypt::encrypt_string(&stored.to_string())?;
        let is_new = db::query!(
            "WITH receipt AS (
                INSERT INTO hook_receipts (id, run_id, request_key, digest, response, created_at)
                VALUES ({hook_id}, {run_id}, {key}, {digest}, {answer}, now())
                ON CONFLICT (run_id, request_key) DO NOTHING
                RETURNING run_id
            ), event AS (
                INSERT INTO hook_events (hook_id, run_id, actor_id, payload, created_at)
                SELECT {hook_id}, run_id, {actor_id}, {payload}, now() FROM receipt
            )
            SELECT EXISTS (SELECT 1 FROM receipt)"
        )
        .select_one_as::<bool>()
        .await?
            == Some(true);

        if is_new {
            signal_waiting(actor_id);
        }

        Ok(is_new)
    }

    /// The hook as PHP reads it back (App\Engine\Sessions\HookEventLog).
    fn event_of(&self, hook: &Hook, response: &Response, stored: &Value, line: Option<&RunningLine>) -> Value {
        let segments = line.map(|line| line.segments.as_slice()).unwrap_or_default();
        let segments: Vec<Value> =
            segments.iter().map(|segment| json!({ "id": segment.id, "text": segment.text })).collect();

        json!({
            "call": hook.payload,
            "textKeys": response.text_keys,
            "segments": segments,
            "line": self.whole_line,
            "response": stored,
            "cameAt": self.came_at,
            "waitedMs": milliseconds_now().saturating_sub(self.came_at),
        })
    }
}

impl StoredResponse {
    fn of(response: &Response, line: Option<&RunningLine>) -> Self {
        Self {
            decision: response.decision,
            reason: response.reason.clone(),
            shell_command: line.and_then(|line| line.source.clone()),
            context: (!response.lines.is_empty()).then(|| response.lines.join("\n")),
            follows: line.map(|line| line.follows.clone()).unwrap_or_default(),
        }
    }
}

/// The card of the agent as it stands now; none when there is none, or one that is stale.
async fn newest_card_of(run: &Run) -> laravel::Result<Option<Value>> {
    let actor_id = &run.actor_id;
    let prepared: Option<Prepared> =
        db::query!("SELECT card FROM tool_cards WHERE actor_id = {actor_id} AND NOT is_stale").select_one_as().await?;

    Ok(prepared.map(|prepared| prepared.card))
}

/// The card; none for one of another run, or one that cannot be read here.
fn card_in(prepared: Value, run: &Run) -> Option<Card> {
    serde_json::from_value::<Card>(prepared).ok().filter(|card| card.run_id == run.id)
}

/// Whether the run is one of the agent, so what its tools gave is open to it.
async fn is_run_of(run_id: &str, actor_id: &str) -> laravel::Result<bool> {
    let is_own = db::query!("SELECT EXISTS (SELECT 1 FROM driver_runs WHERE id = {run_id} AND actor_id = {actor_id})")
        .select_one_as::<bool>()
        .await?;

    Ok(is_own == Some(true))
}

/// Whether PHP is not done yet with the tools the agent used before.
async fn is_behind(run: &Run) -> laravel::Result<bool> {
    let actor_id = &run.actor_id;
    let is_behind = db::query!(
        "SELECT EXISTS (SELECT 1 FROM hook_events WHERE actor_id = {actor_id} AND attempts < {MOST_ATTEMPTS})"
    )
    .select_one_as::<bool>()
    .await?;

    Ok(is_behind != Some(false))
}

/// When the hook reached the front door, in milliseconds of the clock; now when the door did not say it.
fn came_at(request: &Request) -> u64 {
    request.header(DOOR_HEADER).and_then(|text| text.parse().ok()).unwrap_or_else(milliseconds_now)
}

fn milliseconds_now() -> u64 {
    let since = SystemTime::now().duration_since(UNIX_EPOCH).unwrap_or_default();

    u64::try_from(since.as_millis()).unwrap_or_default()
}

/// Lets the worker of PHP that has the agent know that a hook of it waits.
pub fn signal_waiting(actor_id: &str) {
    let mut agents = TO_SIGNAL.lock().unwrap_or_else(PoisonError::into_inner);
    let is_on_its_way = !agents.is_empty();

    agents.insert(actor_id.to_owned());

    if is_on_its_way {
        return;
    }

    task::spawn(async {
        tokio::time::sleep(SIGNAL_DELAY).await;

        let agents = std::mem::take(&mut *TO_SIGNAL.lock().unwrap_or_else(PoisonError::into_inner));
        let names = agents.into_iter().collect::<Vec<_>>().join(",");
        let signal =
            db::query!("SELECT pg_notify('hook_events', name) FROM unnest(string_to_array({names}, ',')) AS name");

        if let Err(fault) = signal.statement().await {
            tracing::warn!(%fault, "The signal that a hook waits was not sent; PHP looks by itself within a second.");
        }
    });
}
