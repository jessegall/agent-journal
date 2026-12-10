<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Unit\Events;

use Domain\Tasks\Events\TaskBlocked;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskDependencyChanged;
use Domain\Tasks\Events\TaskDescribed;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\Events\TaskLogged;
use Domain\Tasks\Events\TaskStarted;
use Domain\Tasks\Events\TaskVerificationRecorded;
use Domain\Tasks\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Assertions\AssertsEventPayloads;

/**
 * The published shape of each fact the Tasks domain raises: its fields with their types, delivered after the
 * commit, with nothing a queued payload cannot carry. TaskStartCommitted is a projection, which is not pinned.
 */
final class TasksEventPayloadTest extends TestCase
{
    use AssertsEventPayloads;

    /**
     * @return iterable<string, array{class-string, array<string, string>}>
     */
    public static function facts(): iterable
    {
        yield 'TaskBlocked' => [
            TaskBlocked::class,
            [
                'taskId' => 'string',
                'previousStatus' => 'Domain\\Tasks\\Enums\\TaskStatus',
                'historyEntryId' => 'string',
            ],
        ];
        yield 'TaskCancelled' => [
            TaskCancelled::class,
            [
                'taskId' => 'string',
                'previousStatus' => 'Domain\\Tasks\\Enums\\TaskStatus',
                'historyEntryId' => 'string',
            ],
        ];
        yield 'TaskVerificationRecorded' => [
            TaskVerificationRecorded::class,
            [
                'taskId' => 'string',
                'verificationId' => 'string',
            ],
        ];
        yield 'TaskDescribed' => [
            TaskDescribed::class,
            [
                'taskId' => 'string',
            ],
        ];
        yield 'TaskFinished' => [
            TaskFinished::class,
            [
                'taskId' => 'string',
                'previousStatus' => 'Domain\\Tasks\\Enums\\TaskStatus',
                'historyEntryId' => 'string',
            ],
        ];
        yield 'TaskLogged' => [
            TaskLogged::class,
            [
                'taskId' => 'string',
                'entryId' => 'string',
            ],
        ];
        yield 'TaskStarted' => [
            TaskStarted::class,
            [
                'taskId' => 'string',
                'actor' => 'App\\Actors\\ActorReference',
                'previousStatus' => 'Domain\\Tasks\\Enums\\TaskStatus',
                'historyEntryId' => 'string',
            ],
        ];
        yield 'TaskDependencyChanged' => [
            TaskDependencyChanged::class,
            [
                'waitId' => 'string',
                'taskId' => 'string',
                'prerequisiteTaskId' => 'string',
                'change' => 'Domain\\Tasks\\Enums\\TaskDependencyChange',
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
