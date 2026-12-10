<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Unit\Events;

use App\Models\Support\Contracts\Identifiable;
use Domain\Documents\Events\DocumentClosed;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentDraftSaved;
use Domain\Documents\Events\DocumentOpened;
use Domain\Documents\Events\DocumentPublished;
use Domain\Documents\Events\DraftKept;
use Domain\Documents\Events\RecordSettled;
use Domain\Documents\Events\ReportFiled;
use Domain\Documents\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\Assertions\AssertsEventPayloads;

/**
 * The published shape of each fact the Documents domain raises: its fields with their types, delivered after the
 * commit, with nothing a queued payload cannot carry.
 */
final class DocumentsEventPayloadTest extends TestCase
{
    use AssertsEventPayloads;

    /**
     * @return iterable<string, array{class-string, array<string, string>}>
     */
    public static function facts(): iterable
    {
        yield 'DocumentClosed' => [
            DocumentClosed::class,
            [
                'documentId' => 'string',
                'number' => 'int',
                'revisionNumber' => 'int',
                'draftId' => 'string',
            ],
        ];
        yield 'DocumentCreated' => [
            DocumentCreated::class,
            [
                'documentId' => 'string',
                'number' => 'int',
                'actor' => 'App\\Actors\\ActorReference',
            ],
        ];
        yield 'DocumentDraftSaved' => [
            DocumentDraftSaved::class,
            [
                'documentId' => 'string',
                'version' => 'int',
                'draftId' => 'string',
            ],
        ];
        yield 'DocumentOpened' => [
            DocumentOpened::class,
            [
                'documentId' => 'string',
                'number' => 'int',
                'draftId' => 'string',
                'author' => 'App\\Actors\\ActorReference',
                'version' => 'int',
            ],
        ];
        yield 'DocumentPublished' => [
            DocumentPublished::class,
            [
                'documentId' => 'string',
                'number' => 'int',
                'revisionNumber' => 'int',
            ],
        ];
        yield 'DraftKept' => [
            DraftKept::class,
            [
                'draftId' => 'string',
                'documentId' => 'string',
                'keptDraftId' => 'string',
            ],
        ];
        yield 'RecordSettled' => [
            RecordSettled::class,
            [
                'record' => Identifiable::class,
            ],
        ];
        yield 'ReportFiled' => [
            ReportFiled::class,
            [
                'reportId' => 'string',
                'number' => 'int',
                'actor' => 'App\\Actors\\ActorReference',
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
