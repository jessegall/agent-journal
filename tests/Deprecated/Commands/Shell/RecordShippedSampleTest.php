<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Processes\Models\ProcessRun;
use App\Projects\Dtos\ProjectSelection;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Commands\RecordShippedSample\RecordShippedSampleCommand;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Rules\ShippedReaderCatalogue;
use App\Shell\ShellRuleRegistry;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A stored sample of a shipped reader becomes a sample run of its request holding the stored bytes as its one part.
 */
#[TestsCommand(RecordShippedSampleCommand::class)]
final class RecordShippedSampleTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_sample_is_recorded_as_one_piece_of_a_sample_run(): void
    {
        $reader = new ShippedReaderCatalogue()->all()[0];
        $core = $reader->coreRuleIn($this->app->make(ShellRuleRegistry::class));
        $digest = hash('sha256', $reader->invocation);
        $this->journal->owner();
        $this->localProject();
        $requestId = $this->journal->asOwner(new OpenShellRequestCommand(
            operation: $reader->invocation,
            bindingDigest: $digest,
            line: $reader->invocation,
            workingFolder: base_path(),
            reason: RequestPauseReason::ReaderRequired,
            projectSelectionKey: ProjectSelection::all()->key(),
        ))->get()->id;
        $this->journal->asOwner(new ProposeShellRuleCommand($requestId, 'shipped', $reader->proposalReplacing($core)));
        $sample = $reader->samples()[0];

        $runId = $this->journal->asOwner(new RecordShippedSampleCommand($requestId, $reader, $sample))->get()->id;

        $this->assertSame(1, ProcessRun::query()->withoutGlobalScopes()->findOrFail($runId)->segments()->count());
    }
}
