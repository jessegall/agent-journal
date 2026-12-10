<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Unit\Events;

use Domain\Comments\Events\CommentPosted;
use Domain\Comments\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Assertions\AssertsEventPayloads;

/**
 * The published shape of each fact the Comments domain raises: its fields with their types, delivered after the
 * commit, with nothing a queued payload cannot carry.
 */
final class CommentsEventPayloadTest extends TestCase
{
    use AssertsEventPayloads;

    /**
     * @return iterable<string, array{class-string, array<string, string>}>
     */
    public static function facts(): iterable
    {
        yield 'CommentPosted' => [
            CommentPosted::class,
            [
                'commentId' => 'string',
                'target' => 'App\Deprecated\Support\Data\RecordIdentity',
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
