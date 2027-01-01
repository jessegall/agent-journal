//! The answer to a hook around a tool.
//!
//! It is given here when all it needs lies ready: the agent has a card that holds now, and PHP has handled every tool
//! before this one. In every other case the hook goes to PHP, which answers it as it always did.

use std::collections::{BTreeSet, HashMap, HashSet};
use std::sync::{LazyLock, Mutex, PoisonError};
use std::time::{Duration, SystemTime, UNIX_EPOCH};

use laravel::http::{IntoResponse, Json, Request, Response as HttpResponse};
use laravel::{OrAbort, crypt, db, str, task};
use serde::{Deserialize, Serialize};
use serde_json::Value;
use shell::Dialect;

use crate::card::{Card, Decision, Findings, Response};
use crate::digest::hash_of;
use crate::given::{take_back, without_given};
use crate::hook::{Event, Hook, Program};
use crate::reach::{Outside, Reach};
use crate::reply::Reply;
use crate::shell_line::{LineAnswer, RULES, Running, RunningLine, answer_to, answer_to_process, learned_shapes};
use crate::tool::{ToolType, ToolUse};
use crate::waiting::{MOST_ATTEMPTS, until_handled};
use crate::whole_line::WholeLine;

/// The name the hook script gives each sending of a hook, the same when it sends it again.
const KEY_HEADER: &str = "journal-hook-key";

/// The header in which the hook script says what the hook is about, such as PreToolUse.
const MOMENT_HEADER: &str = "journal-hook-event";

/// The format a relay accepts for a silent reply that names files.
const FILES_HEADER: &str = "journal-hook-files";

/// The header in which the front door says when a hook came in (App\Http\Middleware\HookTimeRecorder).
const DOOR_HEADER: &str = "journal-came-at";

/// The tools of the journal that search or answer, which stay open without a card that holds.
const ALWAYS_FREE: [&str; 4] = ["search", "messages_create", "message_reactions_add", "processes_await"];

/// The tools of the journal that only read, which PHP holds against its own list
/// (tests/Engine/Triggers/ReadingJournalToolsTest.php).
static READING_TOOLS: LazyLock<HashSet<String>> = LazyLock::new(|| {
    serde_json::from_str(include_str!("../../../resources/hooks/reading-tools.json")).unwrap_or_default()
});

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
    /// Whether this program answers the run by itself also while it has no card that holds.
    is_guarded: bool,
    #[db(json)]
    card: Option<Value>,
    is_stale: bool,
}

/// The card of an agent as PHP wrote it.
#[derive(Debug, db::FromRow)]
struct Prepared {
    #[db(json)]
    card: Option<Value>,
    is_stale: bool,
    is_behind: bool,
}

/// The answer a sending of a hook got before.
#[derive(Debug, db::FromRow)]
struct Receipt {
    digest: String,
    response: String,
}

/// Facts that must still hold when an output refusal is recorded.
struct RefusalGuard {
    card: String,
    foreign_runs: String,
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

/// A waiting hook as PHP reads it from the queue.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct SavedHook<'hook, Call> {
    call: Call,
    text_keys: &'hook [String],
    #[serde(skip_serializing_if = "<[String]>::is_empty")]
    refusal_keys: &'hook [String],
    segments: Vec<SavedSegment<'hook>>,
    line: Option<&'hook WholeLine>,
    response: &'hook StoredResponse,
    came_at: u64,
    waited_ms: u64,
}

/// A wrapped command in a waiting hook.
#[derive(Serialize)]
struct SavedSegment<'hook> {
    id: &'hook str,
    text: &'hook str,
}

/// One sending of a hook.
struct Sending<'request> {
    hook: Hook,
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
        Ok(Ok(reply)) => {
            if request.header(FILES_HEADER) == Some("lines")
                && let Some(lines) = reply.file_lines()
            {
                return Ok(lines.into_response());
            }

            return Ok(Json(reply).into_response());
        }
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
    let Some(mut run) = run_of(&hash_of(token.as_bytes())).await? else {
        return Ok(Err(LeftToPhp::UnknownRun));
    };
    // Which tools of the journal run something outside it stands on the card; a line is that of the program's own shell.
    let Some(hook) = Hook::read(program, body, run.working_folder.as_deref(), &HashMap::new()) else {
        return Ok(Err(LeftToPhp::Unreadable));
    };
    let mut sending = Sending {
        line: line_of(&hook).await?,
        whole_line: whole_line_of(&hook).await?,
        hook,
        key: request.header(KEY_HEADER),
        digest: hash_of(body),
        came_at: came_at(request),
    };

    let mut refusal = Refusal::Unsure;
    let mut output_owners = HashMap::new();

    loop {
        let ready = sending.answer_for(&mut run, refusal, &mut output_owners).await?;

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

    let is_unrestricted = hook.payload.get("permission_mode").and_then(Value::as_str) == Some(UNRESTRICTED_MODE);
    let running = Running {
        // A rewritten line runs without a question, so only a program that asks none gets one.
        takes_rewritten_lines: hook.program == Program::Claude && is_unrestricted,
        follows_in: hook.tool.folder.as_deref(),
        is_unrestricted,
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
        "SELECT run.id::text, run.actor_id::text, run.working_folder, run.is_guarded, prepared.card,
            COALESCE(prepared.is_stale, false) AS is_stale
        FROM driver_runs AS run
        LEFT JOIN tool_cards AS prepared ON prepared.actor_id = run.actor_id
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
    async fn answer_for(
        &mut self,
        run: &mut Run,
        refusal: Refusal,
        output_owners: &mut HashMap<String, bool>,
    ) -> laravel::Result<Ready> {
        let (prepared, is_stale, may_change, is_still_behind) = match refusal {
            Refusal::Unsure => (run.card.take(), run.is_stale, true, false),
            Refusal::WhenHandled | Refusal::Final => {
                let prepared = newest_card_of(run).await?;
                let may_change = refusal == Refusal::WhenHandled && prepared.is_behind;

                let is_still_behind = refusal == Refusal::Final && prepared.is_behind;

                (prepared.card, prepared.is_stale, may_change, is_still_behind)
            }
        };

        if self.hook.is_of_native() {
            return Ok(Err(LeftToPhp::OfNative));
        }

        let current = prepared.as_ref().filter(|_| !is_stale).and_then(|prepared| card_in(prepared, run));
        // Without a card that holds, a tool that reads or answers is judged by what the old one says, and every other
        // tool waits for the new card.
        let is_standing_in = current.is_none() && self.hook.event == Event::ToolRequested;
        let only_reads = self.running_line().is_some_and(|line| line.is_read_only);
        let (card, is_held) = match current {
            Some(card) => (card, false),
            // The end of a tool is never refused and brings no text, so it needs no rules.
            None if self.hook.event == Event::ToolFinished => (Card::default(), false),
            None if !run.is_guarded => return Ok(Err(LeftToPhp::NoCard)),
            None => stand_in(prepared.as_ref(), run, &self.hook.tool, only_reads),
        };
        self.hook.apply_journal_types(&card.journal_tool_types);
        let hook = &self.hook;

        let reach = card.reach_for(&hook.tool).filter(|_| hook.event == Event::ToolRequested);
        let outside = reach.and_then(|reach| reach.outside_of(&hook.tool, only_reads));

        if refusal == Refusal::Unsure
            && !is_standing_in
            && self.key.is_some()
            && let (Some(prepared), Some(reach), Some(outside)) = (prepared.as_ref(), reach, outside.as_ref())
            && let Some(reply) = self.refuse_foreign_outputs(run, prepared, &card, reach, outside).await?
        {
            return Ok(Ok(reply));
        }

        let unchecked = outside.as_ref().and_then(|outside| outside.unchecked);
        let refused_paths = match (reach, outside) {
            (Some(reach), Some(outside)) => Some(Self::refused_paths(run, reach, outside, output_owners).await?),
            (Some(_), None) => None,
            (None, _) => Some(Vec::new()),
        };
        let findings = Findings { line: self.line.as_ref(), refused_paths: refused_paths.as_deref(), unchecked };
        // After a tool nobody waits for a word of the journal: what its states say comes with the next tool.
        let response = match hook.event {
            Event::ToolFinished => Some(Response::default()),
            _ => card.response_to(&hook.tool, hook.event, findings),
        };
        let response = response.unwrap_or_else(|| Response {
            decision: Decision::Deny,
            reason: Some(
                "The Journal could not check this tool. Try a simpler command or name the target file.".into(),
            ),
            ..Response::default()
        });

        if is_standing_in {
            let response = match response.decision {
                // A user stopped the turn, which no new card takes back.
                Decision::Stop => Response { decision: Decision::Stop, reason: response.reason, ..making_ready() },
                decision if is_held || decision >= Decision::Deny => making_ready(),
                _ => Response::default(),
            };

            return self.deliver(run, &card, response).await;
        }

        // A tool the card lets through goes on at once, and so does one refused for what nothing can lift any more:
        // only another refusal may still change.
        let may_lift = response.decision >= Decision::Deny && !response.is_lasting;

        if hook.event == Event::ToolRequested && may_change && may_lift {
            // One that is sent again got its answer before, and waits for nothing.
            let earlier = self.earlier_reply(run, hook, &card).await?;

            return Ok(earlier.unwrap_or(Err(LeftToPhp::Behind)));
        }

        // The agent may have done what the refusal asks for, in a tool PHP has not handled yet.
        let response = match card.catching_up().filter(|_| is_still_behind && may_lift) {
            Some(catching_up) if response.decision == Decision::Deny => catching_up,
            _ => response,
        };

        self.deliver(run, &card, response).await
    }

    /// Writes down the response with its hook and gives the reply; a hook sent again gets the reply it got before.
    async fn deliver(&self, run: &Run, card: &Card, response: Response) -> laravel::Result<Ready> {
        let hook = &self.hook;
        // The end of a tool brings no text, so it says nothing about what still stands on the card.
        let response = match hook.event {
            Event::ToolFinished => response,
            _ => without_given(&run.id, response),
        };
        let line = self.running_line().filter(|_| response.decision < Decision::Deny);

        if !self.is_new(run, &response, line, None).await? {
            take_back(&run.id, &response);

            let earlier = self.earlier_reply(run, hook, card).await?;

            return Ok(earlier.unwrap_or(Err(LeftToPhp::ReusedKey)));
        }

        let source = line.and_then(|line| line.source.as_deref());
        let reply = Reply::to(hook, &response, source).marked_held(hook, card.is_held);
        let reply = if card.shows_lines { reply.shown_to_user(hook, &response) } else { reply };

        Ok(Ok(reply.following(line.map(|line| line.follows.clone()).unwrap_or_default())))
    }

    /// Records a denial only if the card, queue and ownership still support it in the write's snapshot.
    async fn refuse_foreign_outputs(
        &self,
        run: &Run,
        prepared: &Value,
        card: &Card,
        reach: &Reach,
        outside: &Outside,
    ) -> laravel::Result<Option<Reply>> {
        let foreign: Vec<_> = outside.outputs.iter().filter(|(_, id)| id != &run.id).collect();
        if foreign.is_empty() {
            return Ok(None);
        }

        let mut reached = Outside {
            only_reads: outside.only_reads,
            named: outside.named.clone(),
            has_private: outside.has_private,
            walked: outside.walked.clone(),
            outputs: Vec::new(),
            unchecked: outside.unchecked,
        };
        reached.named.extend(foreign.iter().map(|(name, _)| name.clone()));
        if !reach.refuses(&reached) {
            return Ok(None);
        }

        let hook = &self.hook;
        let findings =
            Findings { line: self.line.as_ref(), refused_paths: Some(&reached.named), unchecked: reached.unchecked };
        let Some(response) =
            card.response_to(&hook.tool, hook.event, findings).filter(|response| response.decision == Decision::Deny)
        else {
            return Ok(None);
        };

        let foreign_runs: BTreeSet<_> = foreign.iter().map(|(_, id)| id.as_str()).collect();
        let foreign_runs = foreign_runs.into_iter().collect::<Vec<_>>().join(",");
        let guard = RefusalGuard { card: prepared.to_string(), foreign_runs };
        let response = without_given(&run.id, response);

        let is_new = self.is_new(run, &response, None, Some(&guard)).await?;

        Ok(is_new.then(|| Reply::to(hook, &response, None).marked_held(hook, card.is_held)))
    }

    /// The paths outside the folder of the agent for which the tool is refused, empty for one that may run.
    async fn refused_paths(
        run: &Run,
        reach: &Reach,
        mut outside: Outside,
        output_owners: &mut HashMap<String, bool>,
    ) -> laravel::Result<Vec<String>> {
        let unknown: HashSet<_> =
            outside.outputs.iter().map(|(_, id)| id).filter(|id| !output_owners.contains_key(*id)).collect();

        if !unknown.is_empty() {
            let owned = runs_of(&unknown, &run.actor_id).await?;
            output_owners.extend(unknown.into_iter().map(|id| (id.clone(), owned.contains(id))));
        }

        for (name, output_run) in std::mem::take(&mut outside.outputs) {
            if output_owners.get(&output_run) != Some(&true) {
                outside.named.push(name);
            }
        }

        if !reach.refuses(&outside) {
            return Ok(Vec::new());
        }

        let mut paths = outside.named;
        let walked = outside.walked.into_iter().filter(|folder| !paths.contains(folder)).collect::<Vec<_>>();
        paths.extend(walked);

        Ok(paths)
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
            ..Response::default()
        };
        let reply = Reply::to(hook, &response, stored.shell_command.as_deref()).marked_held(hook, card.is_held);
        let reply = if card.shows_lines { reply.shown_to_user(hook, &response) } else { reply };

        Ok(Some(Ok(reply.following(stored.follows))))
    }

    /// Writes down the hook with its response for PHP to handle, and the response for when the hook is sent again; all in
    /// one statement. Says whether the hook is new: one that was written down before stays as it is.
    async fn is_new(
        &self,
        run: &Run,
        response: &Response,
        line: Option<&RunningLine>,
        guard: Option<&RefusalGuard>,
    ) -> laravel::Result<bool> {
        let hook_id = str::ulid().to_string();
        let (run_id, actor_id) = (&run.id, &run.actor_id);
        let stored = StoredResponse::of(response, line);
        let event = self.event_of(response, &stored, line);
        let payload = crypt::encrypt_string(&serde_json::to_string(&event)?)?;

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
        let answer = crypt::encrypt_string(&serde_json::to_string(&stored)?)?;
        let expected_card = guard.map(|guard| guard.card.as_str());
        let foreign_runs = guard.map(|guard| guard.foreign_runs.as_str());
        let is_new = db::query!(
            "WITH receipt AS (
                INSERT INTO hook_receipts (id, run_id, request_key, digest, response, created_at)
                SELECT {hook_id}, {run_id}, {key}, {digest}, {answer}, now()
                WHERE {expected_card}::jsonb IS NULL OR (
                    EXISTS (SELECT 1 FROM driver_runs
                        WHERE id = {run_id} AND actor_id = {actor_id} AND NOT is_ended)
                    AND EXISTS (SELECT 1 FROM tool_cards
                        WHERE actor_id = {actor_id} AND NOT is_stale AND card::jsonb = {expected_card}::jsonb)
                    AND NOT EXISTS (SELECT 1 FROM hook_events
                        WHERE actor_id = {actor_id} AND attempts < {MOST_ATTEMPTS})
                    AND NOT EXISTS (SELECT 1 FROM driver_runs
                        WHERE actor_id = {actor_id} AND id = ANY(string_to_array({foreign_runs}, ',')::char(26)[]))
                )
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
    fn event_of<'hook>(
        &'hook self,
        response: &'hook Response,
        stored: &'hook StoredResponse,
        line: Option<&'hook RunningLine>,
    ) -> impl Serialize + 'hook {
        let segments = line.map(|line| line.segments.as_slice()).unwrap_or_default();
        let segments = segments.iter().map(|segment| SavedSegment { id: &segment.id, text: &segment.text }).collect();

        SavedHook {
            call: self.hook.original_payload(),
            text_keys: &response.text_keys,
            refusal_keys: &response.refusal_keys,
            segments,
            line: self.whole_line.as_ref(),
            response: stored,
            came_at: self.came_at,
            waited_ms: milliseconds_now().saturating_sub(self.came_at),
        }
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

/// The current card and the pending hooks of the agent as seen in the same database snapshot.
async fn newest_card_of(run: &Run) -> laravel::Result<Prepared> {
    let actor_id = &run.actor_id;
    let prepared = db::query!(
        "SELECT
            (SELECT card FROM tool_cards WHERE actor_id = {actor_id}) AS card,
            COALESCE((SELECT is_stale FROM tool_cards WHERE actor_id = {actor_id}), false) AS is_stale,
            EXISTS (SELECT 1 FROM hook_events WHERE actor_id = {actor_id} AND attempts < {MOST_ATTEMPTS}) AS is_behind"
    )
    .select_one_as()
    .await?;

    prepared.ok_or_else(|| laravel::Error::msg("No hook state was returned for the run"))
}

/// The card that judges a tool while the run has none that holds: the old one without what its triggers refused, or one
/// without rules; true when the tool waits for the new card unless that card stops the turn, as every tool does for
/// an agent the old card holds to talking.
fn stand_in(prepared: Option<&Value>, run: &Run, tool: &ToolUse, only_reads: bool) -> (Card, bool) {
    let old = prepared.and_then(|prepared| Card::deserialize(prepared).ok());
    // The card of another run opens nothing, and still holds back what it refused of a tool that goes on.
    let is_own = old.as_ref().is_some_and(|card| card.run_id == run.id);
    let is_held = old.as_ref().is_some_and(|card| card.is_held);
    let is_free = !is_held && is_free(is_own, run.working_folder.as_deref(), tool, only_reads);
    let old = old.filter(|_| is_free || is_own);
    let mut card = old.map_or_else(Card::default, Card::without_triggers);
    card.is_held = is_held;

    (card, !is_free)
}

/// Whether the tool only reads or answers, so it goes on without a card that holds; a line has to be proven to only read.
fn is_free(has_old_card: bool, folder: Option<&str>, tool: &ToolUse, only_reads: bool) -> bool {
    let reads_inside = || folder.is_some_and(|folder| Reach::reads_inside(folder, tool));

    match tool.journal_name() {
        Some(name) => ALWAYS_FREE.contains(&name) || READING_TOOLS.contains(name),
        // The old card says which folders are open; without one, a file is read only inside the folder of the run.
        None => match tool.sort {
            ToolType::Skill => true,
            ToolType::Read => has_old_card || tool.is_tool_search || reads_inside(),
            ToolType::Shell => only_reads && reads_inside(),
            _ => false,
        },
    }
}

/// The refusal of a tool while the card of its agent is made.
fn making_ready() -> Response {
    let reason = "Try again in a moment: the Journal is still making ready what you may do.";

    Response { decision: Decision::Deny, reason: Some(reason.to_owned()), is_lasting: true, ..Response::default() }
}

/// The card; none for one of another run, or one that cannot be read here.
fn card_in(prepared: &Value, run: &Run) -> Option<Card> {
    Card::deserialize(prepared).ok().filter(|card| card.run_id == run.id)
}

/// Which of the requested runs belong to the agent, so their saved output is open to it.
async fn runs_of(ids: &HashSet<&String>, actor_id: &str) -> laravel::Result<HashSet<String>> {
    let ids = ids.iter().map(|id| id.as_str()).collect::<Vec<_>>().join(",");
    let owned = db::query!(
        "SELECT id::text FROM driver_runs
        WHERE actor_id = {actor_id} AND id = ANY(string_to_array({ids}, ',')::char(26)[])"
    )
    .select_as::<String>()
    .await?;

    Ok(owned.into_iter().collect())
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

#[cfg(test)]
mod tests {
    #![allow(clippy::unwrap_used)]

    use std::cell::Cell;
    use std::sync::Arc;
    use std::sync::atomic::{AtomicUsize, Ordering};

    use laravel::{Application, db};
    use serde_json::json;

    use std::collections::HashMap;

    use crate::card::{Decision, Response};
    use crate::hook::{Hook, PARSES, Program};
    use crate::reply::Reply;
    use crate::test_support;
    use crate::test_support::agent::{Agent, php_answers, rule};

    #[test]
    fn only_what_reads_or_answers_is_free_without_a_card_that_holds() {
        let free = |name: &str| {
            let tool = json!({ "name": format!("mcp__journal__{name}"), "type": "journal" });

            super::is_free(false, None, &serde_json::from_value(tool).unwrap(), false)
        };
        let open = ["overview_read", "documents_index", "plan_overview", "search", "messages_create"];
        let held = ["tasks_delete", "tasks_create", "skills_create", "integration_actions_call", "journal_confirm"];

        for name in open.into_iter().chain(["message_reactions_add", "processes_await"]) {
            assert!(free(name), "{name}");
        }

        for name in held.into_iter().chain(["processes_start", "messages_create_many", "rebuild_index", "mark_read"]) {
            assert!(!free(name), "{name}");
        }
    }

    #[test]
    fn a_line_is_free_without_a_card_only_when_all_it_reads_is_known_to_lie_in_the_folder() {
        let free = |command: &str| {
            let input = json!({ "command": command });
            let tool = json!({ "name": "Bash", "type": "shell", "folder": "/work/app", "input": input });
            let tool = serde_json::from_value(tool).unwrap();

            super::is_free(false, Some("/work/app"), &tool, true)
        };

        for command in ["ls", "cat src/a.go", "rg 'a.*b' src", "cd src && ls -la", "cat a | grep -n x"] {
            assert!(free(command), "{command}");
        }

        for command in [
            "cat ../other/a.go",
            "cat /srv/secret",
            "cat ~/.ssh/id_rsa",
            "cat ~-/a",
            "cat \"$SECRET\"",
            "cat $(cat names)",
            "cat < \"$FILE\"",
            "cd && cat .ssh/id_rsa",
            "cd - && cat a",
            "cat ./..",
            "ls .*",
            "cat .?/a",
            "cat {/srv/a,b}",
            "grep -f/etc/passwd x",
            "cat names | xargs cat",
            "for f in *; do cat \"$f\"; done",
        ] {
            assert!(!free(command), "{command}");
        }
    }

    #[test]
    fn the_card_of_another_run_judges_nothing() {
        let run = super::Run {
            id: "run-2".to_owned(),
            actor_id: "agent".to_owned(),
            working_folder: None,
            is_guarded: true,
            card: None,
            is_stale: false,
        };

        assert!(super::card_in(&json!({ "runId": "run-1", "frames": [] }), &run).is_none());
        assert!(super::card_in(&json!({ "runId": "run-2", "frames": [] }), &run).is_some());
    }

    #[test]
    fn nothing_is_free_on_the_card_of_an_agent_held_to_talking() {
        let run = super::Run {
            id: "run-2".to_owned(),
            actor_id: "agent".to_owned(),
            working_folder: None,
            is_guarded: true,
            card: None,
            is_stale: true,
        };
        let tool = serde_json::from_value(json!({ "name": "Skill", "type": "skill" })).unwrap();
        let waits = |card| super::stand_in(Some(&card), &run, &tool, false).1;

        assert!(!waits(json!({ "runId": "run-2", "frames": [] })));
        assert!(waits(json!({ "runId": "run-1", "frames": [], "isHeld": true })));
    }

    #[test]
    fn the_refusal_of_a_held_agent_is_marked_so_a_panic_keeps_it() {
        let body = br#"{"hook_event_name":"PreToolUse","tool_name":"Bash","tool_input":{"command":"ls"}}"#;
        let hook = Hook::read(Program::Claude, body, None, &HashMap::new()).unwrap();
        let response = Response { decision: Decision::Deny, reason: Some("No.".to_owned()), ..Response::default() };
        let reply_of = |is_held| json!(Reply::to(&hook, &response, None).marked_held(&hook, is_held));

        assert_eq!(reply_of(false), json!({ "stderr": "No.", "exitCode": 2 }));
        assert_eq!(reply_of(true), json!({ "stderr": "No.", "exitCode": 2, "held": true }));
    }

    #[ignore = "needs a Postgres"]
    #[laravel::test(app = test_support::at_postgres)]
    async fn a_refusal_checks_the_card_again_and_parses_the_body_once(app: Application) -> laravel::Result<()> {
        let php = php_answers();
        let agent = Agent::open().await;
        agent.prepare(rule("deny", Some("The edit must wait.")), false).await;

        let refreshes = Arc::new(AtomicUsize::new(0));
        let count = Arc::clone(&refreshes);
        db::listen(move |query| {
            if query.connection == "postgres" && query.sql.contains(" AS is_behind") {
                count.fetch_add(1, Ordering::Relaxed);
            }
        });

        let (reply, parses) = PARSES
            .scope(Cell::new(0), async {
                let reply = agent.send(&app, "PreToolUse", "one").await;

                (reply, PARSES.with(Cell::get))
            })
            .await;

        assert_eq!(reply.assert_ok().json(), json!({ "stderr": "The edit must wait.", "exitCode": 2 }));
        assert_eq!(refreshes.load(Ordering::Relaxed), 1);
        assert_eq!(parses, 1);
        php.assert_nothing_sent();

        Ok(())
    }
}
