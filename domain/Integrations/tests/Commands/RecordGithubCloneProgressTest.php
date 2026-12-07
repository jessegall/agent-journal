<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Bus\Enums\CommandEntry;
use App\Projects\Data\CloneProgressData;
use Domain\Integrations\Commands\RecordGithubCloneProgress\RecordGithubCloneProgressCommand;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;

#[TestsCommand(RecordGithubCloneProgressCommand::class)]
final class RecordGithubCloneProgressTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_records_the_transfer_the_projects_page_displays(): void
    {
        Queue::fake();
        $import = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)
            ->githubAccount('Owner')->githubImport('Owner', credential: 'one-use');
        $progress = CloneProgressData::from(['percent' => 42, 'received' => '8.15 MiB']);

        $result = $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'repository clone',
            new RecordGithubCloneProgressCommand($import->id, $progress),
        )->get();

        $this->assertTrue($result);
        $import->refresh();
        $this->assertSame($progress->percent, $import->progress_percent);
        $this->assertSame($progress->received, $import->progress_received);
    }
}
