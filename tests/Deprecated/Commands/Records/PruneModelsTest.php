<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Records;

use App\Deprecated\Http\Middleware\Support\RecordRequest;
use App\Deprecated\Http\Models\RequestLogEntry;
use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Records\Commands\PruneModels\PruneModelsCommand;
use App\Deprecated\Shell\Models\ShellReceipt;
use App\Deprecated\Support\ReceiptRetention;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Every pruned model loses the records its prunable() query names: an expired request to add a folder goes, its digest
 * with it, and a live one stays; the request log keeps only its newest requests.
 */
#[TestsCommand(PruneModelsCommand::class)]
final class PruneModelsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_expired_record_goes_and_a_live_one_stays(): void
    {
        $owner = $this->journal->owner();
        $expiredId = $owner->asOwner(new IssueProjectExportAttemptCommand('digest-1'))->get()->id;
        $this->travel(ProjectExportAttempt::MINUTE_LIMIT + 1)->minutes();
        $liveId = $owner->asOwner(new IssueProjectExportAttemptCommand('digest-2'))->get()->id;

        $this->journal->asSystem(new PruneModelsCommand());

        $this->assertSame([$liveId], ProjectExportAttempt::query()->acrossActors()->pluck('id')->all());
        $this->assertNotSame($expiredId, $liveId);
    }

    public function test_a_receipt_past_its_refusal_window_goes(): void
    {
        $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand('digest-1'));
        $receiptIds = ShellReceipt::query()->withoutGlobalScopes()->pluck('id')->all();
        $this->travel(ReceiptRetention::STANDARD_DAYS + 1)->days();

        $this->journal->asSystem(new PruneModelsCommand());

        $this->assertNotSame([], $receiptIds);
        $this->assertFalse(ShellReceipt::query()->withoutGlobalScopes()->whereKey($receiptIds)->exists());
    }

    public function test_pruning_with_nothing_due_keeps_every_record(): void
    {
        $owner = $this->journal->owner();
        $liveId = $owner->asOwner(new IssueProjectExportAttemptCommand('digest-1'))->get()->id;

        $this->journal->asSystem(new PruneModelsCommand());

        $this->assertSame([$liveId], ProjectExportAttempt::query()->acrossActors()->pluck('id')->all());
    }

    public function test_the_request_log_keeps_only_its_newest_requests(): void
    {
        config(['journal.request_log.limit' => 2]);
        $middleware = $this->app->make(RecordRequest::class);

        foreach (['first', 'second', 'third'] as $title) {
            $request = $this->jsonRequest(['title' => $title]);
            $middleware->terminate($request, $middleware->handle($request, fn () => new JsonResponse([])));
        }

        $this->journal->asSystem(new PruneModelsCommand());

        $bodies = RequestLogEntry::query()->orderBy('id')->pluck('request_body');
        $titles = $bodies->map(fn (string $body) => json_decode($body, true)['title'])->all();
        $this->assertSame(['second', 'third'], $titles);
    }

    /**
     * @param  array<string, string>  $fields
     */
    private function jsonRequest(array $fields): Request
    {
        $body = (string) json_encode($fields);

        return Request::create('/agent/plans', 'POST', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer secret-1',
        ], content: $body);
    }
}
