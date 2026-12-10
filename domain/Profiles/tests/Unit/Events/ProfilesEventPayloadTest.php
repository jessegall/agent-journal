<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Unit\Events;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Events\ProfileRevisionRevoked;
use Domain\Profiles\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Assertions\AssertsEventPayloads;

/**
 * The published shape of each fact the Profiles domain raises: its fields with their types, delivered after the
 * commit, with nothing a queued payload cannot carry.
 */
final class ProfilesEventPayloadTest extends TestCase
{
    use AssertsEventPayloads;

    /**
     * @return iterable<string, array{class-string, array<string, string>}>
     */
    public static function facts(): iterable
    {
        yield 'ProfileRevisionRevoked' => [
            ProfileRevisionRevoked::class,
            [
                'key' => StartProfileKey::class,
                'revision' => 'int',
                'revisionReference' => 'string',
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
