<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Unit\Events;

use Domain\Rules\Events\RuleApproved;
use Domain\Rules\Events\RuleRefused;
use Domain\Rules\Events\RuleRemoved;
use Domain\Rules\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Assertions\AssertsEventPayloads;

/**
 * The published shape of each fact the Rules domain raises: its fields with their types, delivered after the
 * commit, with nothing a queued payload cannot carry.
 */
final class RulesEventPayloadTest extends TestCase
{
    use AssertsEventPayloads;

    /**
     * @return iterable<string, array{class-string, array<string, string>}>
     */
    public static function facts(): iterable
    {
        yield 'RuleApproved' => [
            RuleApproved::class,
            [
                'ruleId' => 'string',
            ],
        ];
        yield 'RuleRefused' => [
            RuleRefused::class,
            [
                'ruleId' => 'string',
            ],
        ];
        yield 'RuleRemoved' => [
            RuleRemoved::class,
            [
                'ruleId' => 'string',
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
