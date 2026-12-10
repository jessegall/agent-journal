<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Unit\Events;

use Domain\Sequences\Events\SequenceStarted;
use Domain\Sequences\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Assertions\AssertsEventPayloads;

/**
 * The published shape of each fact the Sequences domain raises: its fields with their types, delivered after the
 * commit, with nothing a queued payload cannot carry.
 */
final class SequencesEventPayloadTest extends TestCase
{
    use AssertsEventPayloads;

    /**
     * @return iterable<string, array{class-string, array<string, string>}>
     */
    public static function facts(): iterable
    {
        yield 'SequenceStarted' => [
            SequenceStarted::class,
            [
                'runId' => 'string',
                'target' => 'App\Deprecated\States\Data\StackTarget',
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
