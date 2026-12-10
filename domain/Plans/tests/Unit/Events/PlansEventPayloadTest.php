<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Unit\Events;

use Domain\Plans\Events\PlanCancelled;
use Domain\Plans\Events\PlanFinished;
use Domain\Plans\Events\PlanReviewCancelled;
use Domain\Plans\Events\PlanReviewDecided;
use Domain\Plans\Events\PlanReviewRequested;
use Domain\Plans\Events\PlanStarted;
use Domain\Plans\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Assertions\AssertsEventPayloads;

/**
 * The published shape of each fact the Plans domain raises: its fields with their types, delivered after the
 * commit, with nothing a queued payload cannot carry. PlanProgressChanged is a projection, which is not pinned.
 */
final class PlansEventPayloadTest extends TestCase
{
    use AssertsEventPayloads;

    /**
     * @return iterable<string, array{class-string, array<string, string>}>
     */
    public static function facts(): iterable
    {
        yield 'PlanCancelled' => [
            PlanCancelled::class,
            [
                'planId' => 'string',
                'cancelledBy' => 'App\\Actors\\ActorReference',
            ],
        ];
        yield 'PlanFinished' => [
            PlanFinished::class,
            [
                'planId' => 'string',
                'finishedBy' => 'App\\Actors\\ActorReference',
            ],
        ];
        yield 'PlanReviewCancelled' => [
            PlanReviewCancelled::class,
            [
                'planId' => 'string',
                'editionId' => 'string',
            ],
        ];
        yield 'PlanReviewDecided' => [
            PlanReviewDecided::class,
            [
                'planId' => 'string',
                'editionId' => 'string',
                'decision' => 'Domain\\Plans\\Enums\\PlanReviewStatus',
            ],
        ];
        yield 'PlanReviewRequested' => [
            PlanReviewRequested::class,
            [
                'planId' => 'string',
                'editionId' => 'string',
                'reviewers' => 'array',
                'planNumber' => 'int',
            ],
        ];
        yield 'PlanStarted' => [
            PlanStarted::class,
            [
                'planId' => 'string',
                'startedBy' => 'App\\Actors\\ActorReference',
            ],
        ];
    }

    /**
     * @param  class-string  $event
     * @param  array<string, string>  $fields
     */
    #[DataProvider('facts')]
    public function test_a_fact_keeps_its_published_shape(string $event, array $fields): void
    {
        $this->assertKeepsItsPublishedShape($event, $fields);
    }
}
