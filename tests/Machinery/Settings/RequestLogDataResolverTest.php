<?php

declare(strict_types=1);

namespace Tests\Machinery\Settings;

use App\Http\Pages\Settings\Resolvers\RequestLogDataResolver;
use App\Http\Requests\Log\Data\RequestLogListItemData;
use App\Http\Requests\Log\Data\RequestLogPageData;
use App\Http\Requests\Log\Data\RequestLogPageInput;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * The request log reads newest first and keeps only what its filters ask for, counting the whole log beside the
 * matching requests.
 */
#[TestsMachinery(RequestLogDataResolver::class)]
final class RequestLogDataResolverTest extends TestCase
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

        $this->assertSame(['/no-such-page'], array_map(fn (RequestLogListItemData $record) => $record->path, $page->items));
        $this->assertSame([2, 1], [$page->total, $page->matching]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function read(array $filters): RequestLogPageData
    {
        $input = RequestLogPageInput::validateAndCreate($filters);

        return $this->app->make(RequestLogDataResolver::class)->olderPage($input);
    }
}
