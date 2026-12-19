<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Commands\CheckToolkitArchive\VerifyToolkitArchiveCommand;
use Domain\Toolkits\Commands\RecordArchiveFindings\RecordArchiveFindingsCommand;
use Domain\Toolkits\Data\ArchiveFindingsData;
use Domain\Toolkits\Data\VerifyToolkitArchiveData;
use Domain\Toolkits\Enums\ArchiveStatus;
use Domain\Toolkits\Events\ToolkitArchiveChanged;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Jobs\InspectToolkitArchive;
use Domain\Toolkits\Models\ToolkitArchive;
use Illuminate\Support\Facades\Queue;
use Override;

#[CommandTest(RecordArchiveFindingsCommand::class)]
final class RecordArchiveFindingsTest extends EngineTestCase
{
    /**
     * The digest of the program the check found.
     */
    private const string PROGRAM_DIGEST = 'b5bb9d8014a0f9b1d61e21e796d78dccdf1352f23cd32812f4850b878ae4944c';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        Queue::fake([InspectToolkitArchive::class]);
    }

    public function test_findings_with_programs_mark_the_archive_checked_with_their_digests(): void
    {
        $archiveId = $this->checkingArchive();

        $this->recordEvents();

        $this->dispatch(new RecordArchiveFindingsCommand($archiveId, $this->foundPrograms()));

        $archive = ToolkitArchive::query()->findOrFail($archiveId);

        $this->assertTrue($archive->status->is(ArchiveStatus::Checked));
        $this->assertSame(self::PROGRAM_DIGEST, $archive->programList()[0]->sha256->get());
        $this->assertTrue($archive->problem->isEmpty());
        $this->assertRaised(ToolkitArchiveChanged::class, self::isChecked(...));
    }

    public function test_findings_with_a_problem_refuse_the_archive_and_keep_why(): void
    {
        $archiveId = $this->checkingArchive();
        $problem = ArchiveRefused::architecture('duckdb', 'linux/arm64')->getMessage();

        $this->dispatch(new RecordArchiveFindingsCommand($archiveId, $this->foundProblem($problem)));

        $archive = ToolkitArchive::query()->findOrFail($archiveId);

        $this->assertTrue($archive->status->is(ArchiveStatus::Refused));
        $this->assertSame($problem, $archive->problem->get());
    }

    public function test_findings_that_come_after_the_check_ended_change_nothing(): void
    {
        $archiveId = $this->checkingArchive();
        $problem = ArchiveRefused::architecture('duckdb', 'linux/arm64')->getMessage();

        $this->dispatch(new RecordArchiveFindingsCommand($archiveId, $this->foundPrograms()));
        $this->dispatch(new RecordArchiveFindingsCommand($archiveId, $this->foundProblem($problem)));

        $archive = ToolkitArchive::query()->findOrFail($archiveId);

        $this->assertTrue($archive->status->is(ArchiveStatus::Checked));
        $this->assertTrue($archive->problem->isEmpty());
    }

    public function test_a_check_that_broke_off_refuses_the_archive(): void
    {
        $archiveId = $this->checkingArchive();

        new InspectToolkitArchive($archiveId)->failed();

        $archive = ToolkitArchive::query()->findOrFail($archiveId);

        $this->assertTrue($archive->status->is(ArchiveStatus::Refused));
        $this->assertSame(ArchiveRefused::unfinished()->getMessage(), $archive->problem->get());
    }

    /**
     * The id of a new archive waiting for its check.
     */
    private function checkingArchive(): string
    {
        $data = VerifyToolkitArchiveData::new('DuckDB', 'https://releases.example/duckdb.zip', self::PROGRAM_DIGEST, 'linux/arm64', [
            [
                'member' => 'duckdb',
                'command' => 'duckdb',
                'arguments' => '--version',
            ],
        ]);

        return $this->dispatch(new VerifyToolkitArchiveCommand($data))->id;
    }

    /**
     * What a check that found the program with its digest gives.
     */
    private function foundPrograms(): ArchiveFindingsData
    {
        return ArchiveFindingsData::new([
            [
                'member' => 'duckdb',
                'command' => 'duckdb',
                'arguments' => '--version',
                'sha256' => self::PROGRAM_DIGEST,
            ],
        ]);
    }

    /**
     * What a check that refused the archive for the problem gives.
     */
    private function foundProblem(string $problem): ArchiveFindingsData
    {
        return ArchiveFindingsData::new([], $problem);
    }

    /**
     * Whether the change says the archive was checked.
     */
    private static function isChecked(ToolkitArchiveChanged $change): bool
    {
        return $change->status->is(ArchiveStatus::Checked);
    }
}
