<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Utils\Contracts\SharedValues;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * Associates a successful delivery with the tool request that made it.
 */
#[Scoped]
final readonly class RunDeliveries
{
    /**
     * How long the delivery of a call that is not recorded yet is kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86_400;

    private const string SUBJECT = 'subject';

    public function __construct(
        private CurrentRun $current,
        private SharedValues $values,
        private DatabaseManager $database,
    ) {}

    /**
     * The request that started the tool in this run, when it can be identified.
     *
     * @param  string  $tool
     * @param  array<string, mixed>  $meta
     * @return Option<string>
     */
    public function requestOf(string $tool, array $meta): Option
    {
        foreach ($this->current->origin()->flatMap(self::runOf(...)) as $run) {
            $requests = $run->turn()->deliveryRequests()->forJournalTool($tool)->stillRunning();

            foreach ($run->toolCallIdOf($meta) as $callId) {
                $requests->withDriverCallIds([$callId]);
            }

            $found = $requests->limit(2)->get();

            if ($found->count() === 1) {
                return Option::fromValue($found->firstOrFail()->id);
            }
        }

        return new None();
    }

    /**
     * The driver's id of the tool call behind the request; none when the driver names none.
     *
     * @param  array<string, mixed>  $meta
     * @return Option<string>
     */
    public function callOf(array $meta): Option
    {
        return $this->current->origin()->flatMap(self::runOf(...))
            ->flatMap(static fn (DriverRun $run): Option => $run->toolCallIdOf($meta));
    }

    /**
     * Keeps the destination of a call whose hook is not recorded yet, once the action is kept for good.
     */
    public function keep(string $callId, string $subject): void
    {
        foreach ($this->current->origin() as $origin) {
            $key = self::keyOf($origin, $callId);
            $kept = [self::SUBJECT => $subject];
            $connection = $this->database->connection();

            $this->schedule($connection, $key, $kept);
        }
    }

    /**
     * Keeps a delivery destination after the transaction commits.
     *
     * @param  Connection  $connection
     * @param  string  $key
     * @param  array{subject: string}  $kept
     */
    private function schedule(Connection $connection, string $key, array $kept): void
    {
        $connection->afterCommit(fn () => $this->saveKeptDestination($key, $kept));
    }

    /**
     * Keeps a delivery destination for later recording.
     *
     * @param  string  $key
     * @param  array{subject: string}  $kept
     */
    private function saveKeptDestination(string $key, array $kept): void
    {
        $this->values->change($key, self::KEPT_SECONDS_LIMIT, static fn (): array => $kept);
    }

    /**
     * Writes the kept destination of the call on its request, which is recorded by now.
     */
    public function recordKept(RunOrigin $origin, HookCall $call): void
    {
        foreach ($call->toolUseId() as $callId) {
            $kept = $this->values->read(self::keyOf($origin, $callId));

            foreach (Option::fromArraysValue($kept, self::SUBJECT) as $subject) {
                foreach (self::runOf($origin) as $run) {
                    $requests = $run->turn()->deliveryRequests()->withDriverCallIds([$callId]);

                    $requests->update(['delivery_subject' => $subject]);
                }
            }
        }
    }

    /**
     * Records the actual destination of a successful tool action.
     */
    public function record(string $requestId, string $subject): void
    {
        foreach ($this->current->origin()->flatMap(self::runOf(...)) as $run) {
            $run->turn()->deliveryRequests()->whereKey($requestId)->update(['delivery_subject' => $subject]);
        }
    }

    /**
     * Whether this tool delivered to the subject of its own run.
     */
    public function deliveredBy(RunOrigin $origin, HookCall $call): bool
    {
        foreach ($call->toolUseId() as $callId) {
            return self::runOf($origin)
                ->filter(static fn (DriverRun $run): bool => $run->turn()->hasDelivered($callId))
                ->isDefined();
        }

        return false;
    }

    /**
     * Whether the current run answered in the given subject in its turn.
     */
    public function hasAnswered(string $subject): bool
    {
        return $this->current->origin()->flatMap(self::runOf(...))
            ->filter(static fn (DriverRun $run): bool => $run->subject === $subject && $run->turn()->hasAnswered())
            ->isDefined();
    }

    /**
     * Whether the current run answered in the given subject and did no other work since.
     */
    public function hasJustAnswered(string $subject): bool
    {
        return $this->current->origin()->flatMap(self::runOf(...))
            ->filter(static fn (DriverRun $run): bool => $run->subject === $subject && $run->turn()->hasJustAnswered())
            ->isDefined();
    }

    /**
     * What the agent wrote at the stops the journal refused right after its newest answer, which only closes that answer;
     * nothing it wrote after other work.
     *
     * @param  RunOrigin  $origin
     * @return list<string>
     */
    public function wordsClosingReply(RunOrigin $origin): array
    {
        return self::runOf($origin)
            ->map(static fn (DriverRun $run): array => $run->turn()->wordsClosingReply())
            ->getOrElse([]);
    }

    /**
     * Whether the agent wrote these words at a refused stop right after its newest answer, so they only close that one.
     */
    public function isClosingReply(RunOrigin $origin, string $words): bool
    {
        $closing = array_map(trim(...), $this->wordsClosingReply($origin));

        return in_array(trim($words), $closing, true);
    }

    /**
     * The key the destination of the call is kept under.
     */
    private static function keyOf(RunOrigin $origin, string $callId): string
    {
        return "run-delivery:{$origin->runId}:{$callId}";
    }

    /**
     * The run that owns the request, while it can still receive tool calls.
     *
     * @param  RunOrigin  $origin
     * @return Option<DriverRun>
     */
    private static function runOf(RunOrigin $origin): Option
    {
        return DriverRun::query()->whereKey($origin->runId)
            ->forOrigin($origin->actorId, $origin->subject)->notEnded()->option();
    }
}
