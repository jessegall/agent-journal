<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Http;

use App\Http\Commands\RecordRequest\RecordRequestCommand;
use App\Http\Events\PageDataChanged;
use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\Dtos\RecordedRequest;
use App\Http\Requests\Log\Dtos\Support\RequestLogLine;
use App\Support\Reads\Dtos\ReadCount;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A finished request is kept in the request log, and the open request log page is told unless it was that page's own
 * read.
 */
#[TestsCommand(RecordRequestCommand::class)]
final class RecordRequestTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_request_is_kept_and_the_log_page_told(): void
    {
        Event::fake([PageDataChanged::class]);

        $this->journal->asSystem(new RecordRequestCommand($this->recordedRequest(), false));

        $this->assertSame(1, RequestLogEntry::query()->count());
        Event::assertDispatched(PageDataChanged::class);
    }

    public function test_the_log_pages_own_read_is_kept_without_telling_the_page(): void
    {
        Event::fake([PageDataChanged::class]);

        $this->journal->asSystem(new RecordRequestCommand($this->recordedRequest(), true));

        $this->assertSame(1, RequestLogEntry::query()->count());
        Event::assertNotDispatched(PageDataChanged::class);
    }

    private function recordedRequest(): RecordedRequest
    {
        return new RecordedRequest(new RequestLogLine('GET', '/tasks', 'tasks', 200, 12), new ReadCount(), null, []);
    }
}
