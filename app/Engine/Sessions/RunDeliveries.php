<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Container\Attributes\Scoped;

/**
 * Associates a successful delivery with the tool request that made it.
 */
#[Scoped]
final readonly class RunDeliveries
{
    public function __construct(private CurrentRun $current) {}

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
