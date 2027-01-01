<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Data\HookEventData;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\HookWait;
use App\Engine\Sessions\Dto\WorkerShare;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use stdClass;

/**
 * Keeps the hooks that got their response until they are handled, in the order they came. What a hook holds is encrypted,
 * as a tool can print anything.
 */
#[Scoped]
final readonly class HookEventLog
{
    /**
     * The table of the waiting hooks.
     */
    private const string TABLE = 'hook_events';

    /**
     * How often a hook is tried before it is set aside.
     */
    private const int MOST_ATTEMPTS = 3;

    /**
     * The minutes after which a hook that was set aside is tried once more, by how often it was tried again before.
     */
    private const array RETRY_MINUTES = [10, 60];

    /**
     * How long a hook that was set aside is kept, in days, so its cause can be found.
     */
    private const int KEPT_DAYS = 7;

    public function __construct(private ConnectionInterface $database, private StringEncrypter $encrypter) {}

    /**
     * Keeps a tool's refusal behind the hooks that wait, so it is written once the request of its call is.
     */
    public function addToolRefusal(string $runId, string $actorId, ToolRefusalData $refusal): void
    {
        $payload = json_encode(['refusal' => $refusal->toArray()], JSON_THROW_ON_ERROR);

        $this->database->table(self::TABLE)->insert([
            'hook_id' => Str::lower((string) Str::ulid()),
            'run_id' => $runId,
            'actor_id' => $actorId,
            'payload' => $this->encrypter->encryptString($payload),
            'created_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * The hooks of the first run of the actor that waits, the first that came on top. One that failed before comes alone,
     * so it holds up no other when it fails again.
     *
     * @param  string  $actorId
     * @param  int  $most
     * @return list<HookEvent>
     */
    public function waitingFor(string $actorId, int $most): array
    {
        $waiting = $this->waiting()->where('actor_id', $actorId)->orderBy('id')->limit($most)->get();

        return self::triedTogether($waiting)->map($this->eventIn(...))->values()->all();
    }

    /**
     * The hooks of the actor's run that wait, the last that came on top. Each is decrypted only once it is looked at.
     *
     * @param  string  $actorId
     * @param  string  $runId
     * @param  int  $most
     * @return LazyCollection<int, HookEvent>
     */
    public function newestOf(string $actorId, string $runId, int $most): LazyCollection
    {
        return $this->waiting()
            ->where('actor_id', $actorId)
            ->where('run_id', $runId)
            ->orderByDesc('id')
            ->limit($most)
            ->get()
            ->lazy()
            ->map($this->eventIn(...))
            ->filter(static fn (HookEvent $event): bool => $event->isHook());
    }

    /**
     * Whether a hook of the actor waits.
     */
    public function isWaitingFor(string $actorId): bool
    {
        return $this->waiting()->where('actor_id', $actorId)->exists();
    }

    /**
     * Whether a hook of the actor waits that gave it words; also true when more wait than are looked at.
     *
     * @param  string  $actorId
     * @param  int  $most
     * @return bool
     */
    public function hasWaitingWordsFor(string $actorId, int $most): bool
    {
        $waiting = $this->waiting()->where('actor_id', $actorId)->limit($most + 1)->get();

        if ($waiting->count() > $most) {
            return true;
        }

        return $waiting->map($this->eventIn(...))->contains(static fn (HookEvent $event): bool => $event->hasGivenWords());
    }

    /**
     * The actors of the share whose hooks wait, the one that waits longest first, among those that wait longest of all.
     *
     * @param  WorkerShare  $share
     * @return list<string>
     */
    public function waitingActorIds(WorkerShare $share = new WorkerShare()): array
    {
        $actorIds = $this->waiting()
            ->groupBy('actor_id')
            ->orderByRaw('min(id)')
            ->limit(QueryLimit::RECORD_LIMIT)
            ->pluck('actor_id');

        return $actorIds->filter($share->has(...))->values()->all();
    }

    /**
     * Lets go of the hooks once they are handled.
     *
     * @param  list<HookEvent>  $events
     */
    public function forget(array $events): void
    {
        $this->database->table(self::TABLE)->whereIn('hook_id', array_column($events, 'hookId'))->delete();
    }

    /**
     * Counts a failed attempt for the first hook of the actor that waits, which sets it aside after the last one, with the
     * time of its next try while it has one left.
     */
    public function countFailure(string $actorId): void
    {
        $oldest = $this->waiting()->where('actor_id', $actorId)->orderBy('id')->limit(1);
        $first = $oldest->get(['id', 'attempts', 'retries']);

        foreach ($first as $record) {
            $attempts = $record->attempts + 1;

            $this->database->table(self::TABLE)->where('id', $record->id)->update([
                'attempts' => $attempts,
                'next_try_at' => self::nextTryFor($attempts, $record->retries)->getOrElse(null),
            ]);
        }
    }

    /**
     * Puts each hook whose next try is due back in line, for one attempt.
     */
    public function reopenDue(): void
    {
        $due = $this->setAside()->where('next_try_at', '<=', CarbonImmutable::now());

        $due->incrementEach(['retries' => 1], [
            'attempts' => self::MOST_ATTEMPTS - 1,
            'next_try_at' => null,
        ]);
    }

    /**
     * How many hooks stay aside and are never tried again.
     */
    public function countSetAsideForGood(): int
    {
        return $this->setAside()->whereNull('next_try_at')->count();
    }

    /**
     * Lets go of the hooks that were set aside long ago. One that waits stays, however old it is.
     */
    public function deleteOld(): void
    {
        $oldest = CarbonImmutable::now()->subDays(self::KEPT_DAYS);

        $this->setAside()->where('created_at', '<', $oldest)->delete();
    }

    /**
     * The first hook alone when it failed before, or else all of its run until the first that did.
     *
     * @param  Collection<int, stdClass>  $waiting
     * @return Collection<int, stdClass>
     */
    private static function triedTogether(Collection $waiting): Collection
    {
        $runId = $waiting->value('run_id');

        $untilFailed = $waiting->takeWhile(static fn (stdClass $record): bool => $record->run_id === $runId)
            ->takeUntil(static fn (stdClass $record): bool => $record->attempts > 0);

        return $untilFailed->whenEmpty(static fn (): Collection => $waiting->take(1));
    }

    /**
     * The hooks that are not set aside.
     */
    private function waiting(): Builder
    {
        return $this->database->table(self::TABLE)->where('attempts', '<', self::MOST_ATTEMPTS);
    }

    /**
     * The hooks that failed too often to be tried again.
     */
    private function setAside(): Builder
    {
        return $this->database->table(self::TABLE)->where('attempts', '>=', self::MOST_ATTEMPTS);
    }

    /**
     * When a hook is tried again; none while it still waits and once it was tried again as often as it may.
     *
     * @param  int  $attempts
     * @param  int  $retries
     * @return Option<CarbonImmutable>
     */
    private static function nextTryFor(int $attempts, int $retries): Option
    {
        if ($attempts < self::MOST_ATTEMPTS) {
            return new None();
        }

        return Option::fromArraysValue(self::RETRY_MINUTES, $retries)
            ->map(static fn (int $minutes): CarbonImmutable => CarbonImmutable::now()->addMinutes($minutes));
    }

    /**
     * The hook a record holds.
     */
    private function eventIn(stdClass $record): HookEvent
    {
        $payload = $this->encrypter->decryptString($record->payload);
        $values = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);

        foreach (Option::given($values['report'] ?? null) as $report) {
            $runs = RecordShellSegmentRunsData::validateAndCreate($report);

            return HookEvent::ofLineReport($record->hook_id, $record->run_id, $runs);
        }

        foreach (Option::given($values['refusal'] ?? null) as $refused) {
            $refusal = ToolRefusalData::validateAndCreate($refused);

            return HookEvent::ofToolRefusal($record->hook_id, $record->run_id, $refusal);
        }

        $stored = HookEventData::from($values);

        return new HookEvent(
            $record->hook_id,
            $record->run_id,
            $stored->call,
            $stored->response->asResponse(),
            $stored->textKeys,
            $stored->segments,
            $stored->refusalKeys,
            self::waitIn($stored),
            $stored->line,
        );
    }

    /**
     * How long the agent waited for the response, when that was not counted yet.
     *
     * @param  HookEventData  $stored
     * @return Option<HookWait>
     */
    private static function waitIn(HookEventData $stored): Option
    {
        foreach ($stored->cameAt as $cameAt) {
            return $stored->waitedMs->map(static fn (int $waitedMs): HookWait => new HookWait($cameAt, $waitedMs));
        }

        return new None();
    }
}
