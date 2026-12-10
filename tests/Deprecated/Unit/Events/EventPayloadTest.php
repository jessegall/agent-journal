<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Events;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\Events\EventPayloadCatalogue;
use Tests\Deprecated\Support\Assertions\AssertsEventPayloads;
use Tests\Deprecated\TestCase;

/**
 * Every published fact keeps its shape: its fields and their types, actor fields included, its delivery after the
 * commit, and a payload a queue can carry.
 */
final class EventPayloadTest extends TestCase
{
    use AssertsEventPayloads;

    /**
     * @return iterable<string, array{class-string, array<string, string>}>
     */
    public static function facts(): iterable
    {
        foreach (EventPayloadCatalogue::facts() as $event => $shape) {
            $name = class_basename($event).' keeps its fields';

            yield $name => [$event, $shape['fields']];
        }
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

    public function test_requests_and_projections_are_named_and_skipped(): void
    {
        $this->assertSame(
            ['request', 'projection'],
            array_values(array_unique(array_values(EventPayloadCatalogue::skipped()))),
        );
        $this->assertSame([], array_intersect_key(EventPayloadCatalogue::skipped(), EventPayloadCatalogue::facts()));
    }
}
