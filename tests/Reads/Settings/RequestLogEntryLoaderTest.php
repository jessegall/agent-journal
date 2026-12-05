<?php

declare(strict_types=1);

namespace Tests\Reads\Settings;

use App\Http\Loaders\Settings\RequestLogEntryLoader;
use App\Http\Models\RequestLogEntry;
use App\Http\Requests\Log\Data\RequestLogEntryInput;
use App\Http\Requests\Log\RequestMask;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\TestCase;

/**
 * One request of the log opens whole, its secret headers still carrying the mark they were kept with.
 */
#[TestsRead(RequestLogEntryLoader::class)]
final class RequestLogEntryLoaderTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['request_logs'];

    public function test_a_request_opens_with_its_masked_headers(): void
    {
        $this->journal->owner()->actAs('Owner');
        $this->withHeader('Authorization', 'Bearer secret-1')->get('/login');
        $id = RequestLogEntry::query()->sole()->id;

        $loader = $this->app->make(RequestLogEntryLoader::class);

        $entry = $loader(RequestLogEntryInput::validateAndCreate(['id' => $id]));

        $authorization = collect($entry->requestHeaders)->firstWhere('name', 'authorization');

        $this->assertSame(
            ['/login', true, null],
            [$entry->item->path, $authorization?->isMasked, $authorization?->value],
        );
        $this->assertSame(RequestMask::MASKED, $entry->maskedMark);
    }
}
