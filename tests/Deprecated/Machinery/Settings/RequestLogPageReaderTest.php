<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Settings;

use App\Deprecated\Http\Requests\Log\Data\RequestLogListItemData;
use App\Deprecated\Http\Requests\Log\Data\RequestLogPageData;
use App\Deprecated\Http\Requests\Log\Data\RequestLogPageInput;
use App\Deprecated\Http\Requests\Log\RequestLogPageReader;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * The request log reads newest first and keeps only what its filters ask for, counting the whole log beside the
 * matching requests.
 */
#[TestsMachinery(RequestLogPageReader::class)]
final class RequestLogPageReaderTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['request_logs'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->actAs('Owner');
        $this->get('/login');
        $this->get('/no-such-page');
    }

    public function test_the_log_reads_newest_first(): void
    {
        $page = $this->read([]);

        $paths = array_map(fn (RequestLogListItemData $record) => $record->path, $page->items);

        $this->assertSame(['/no-such-page', '/login'], $paths);
        $this->assertSame([2, 2, null], [$page->total, $page->matching, $page->nextBeforeId]);
    }

    public function test_a_status_class_keeps_only_its_requests(): void
    {
        $page = $this->read(['statusClass' => 4]);

        $paths = array_map(fn (RequestLogListItemData $record) => $record->path, $page->items);

        $this->assertSame(['/no-such-page'], $paths);
        $this->assertSame([2, 1], [$page->total, $page->matching]);
    }

    public function test_an_older_page_reads_on_from_its_cursor(): void
    {
        $newest = $this->read([])->items[0]->id;
        $input = RequestLogPageInput::validateAndCreate(['beforeId' => $newest]);

        $page = $this->app->make(RequestLogPageReader::class)->older($input);

        $paths = array_map(fn (RequestLogListItemData $record) => $record->path, $page->items);

        $this->assertSame(['/login'], $paths);
        $this->assertNull($page->nextBeforeId);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function read(array $filters): RequestLogPageData
    {
        $input = RequestLogPageInput::validateAndCreate($filters);

        return $this->app->make(RequestLogPageReader::class)->newest($input);
    }
}
