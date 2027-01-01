<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Dispatching\WaitingWorkWriter;
use Carbon\CarbonImmutable;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Jobs\RemoveDemoContainers;
use Domain\Demos\Jobs\StartDemoRun;
use Domain\Demos\Resources\DemoResource;
use Generator;

/**
 * The work a changed demo leaves: its deadline for the dispatcher, and containers to start or remove.
 */
final readonly class DemoFollowUp
{
    public const string DISPATCHER = 'demos.demo-stop';

    public function __construct(private WaitingWorkWriter $waiting) {}

    /**
     * Gives the dispatcher a changed deadline and gives the jobs of the change.
     */
    public function of(DemoResource $before, DemoResource $after): Generator
    {
        $isRescheduled = self::deadlineOf($before) !== self::deadlineOf($after);

        if ($isRescheduled) {
            foreach ($after->deadlineAt as $deadline) {
                $this->waiting->dueAt(self::DISPATCHER, $deadline);
            }
        }

        if ($after->state->is(DemoState::Starting) && $before->runNumber !== $after->runNumber) {
            yield new StartDemoRun($after->id, $after->runNumber);
        }

        $hasContainers = $after->appContainerId->isDefined() || $after->relayContainerId->isDefined();
        $hasFiles = $after->state->is(DemoState::Deleted) && $after->sourceBytes > 0;
        $isLeft = ! $after->state->isLive() && ($hasContainers || $hasFiles) && $isRescheduled;

        // A run that ends is cleared also without a recorded id, as a worker may have died while it started one.
        $hasEnded = $before->state->isLive() && ! $after->state->isLive();

        if ($hasEnded || $isLeft || self::isNewlyDeleted($before, $after)) {
            yield new RemoveDemoContainers($after->id, $after->runNumber);
        }
    }

    /**
     * Whether the change deleted the demo.
     */
    private static function isNewlyDeleted(DemoResource $before, DemoResource $after): bool
    {
        return $after->state->is(DemoState::Deleted) && ! $before->state->is(DemoState::Deleted);
    }

    /**
     * The deadline in milliseconds; zero without one.
     */
    private static function deadlineOf(DemoResource $demo): int
    {
        return $demo->deadlineAt
            ->map(static fn (CarbonImmutable $deadline): int => (int) $deadline->getTimestampMs())
            ->getOrElse(0);
    }
}
