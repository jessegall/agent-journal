<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

#[CommandTest(CreatePublicationVersionCommand::class)]
final class CreatePublicationVersionTest extends EngineTestCase
{
    public function test_the_same_files_keep_their_version_and_a_changed_file_makes_the_next(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, self::filesOf('aaaa')));
        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, self::filesOf('aaaa')));

        $versionsOfSameFiles = $this->tableSizeOf('publication_versions');

        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, self::filesOf('bbbb')));

        $this->assertSame(1, $versionsOfSameFiles);
        $this->assertDatabaseCount('publication_versions', 2);
        $this->assertDatabaseCount('agent_publications', 1);
    }

    public function test_a_delivery_requested_before_the_newest_keeps_the_version_in_use(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $actorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreatePublicationVersionCommand($actorId, 0, self::filesOf('aaaa')),
        )->selectedDigest->get();

        $this->dispatch(new PublishAgentFilesCommand([$actorId]));

        $late = $this->dispatch(
            new CreatePublicationVersionCommand($actorId, 0, self::filesOf('bbbb')),
        )->selectedDigest->get();

        $newest = $this->dispatch(
            new CreatePublicationVersionCommand($actorId, 1, self::filesOf('cccc')),
        )->selectedDigest->get();

        $this->assertSame($first, $late);
        $this->assertNotSame($first, $newest);
    }

    public function test_text_that_comes_back_takes_its_version_again(): void
    {
        $actorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreatePublicationVersionCommand($actorId, 0, self::filesOf('aaaa')),
        )->selectedDigest->get();

        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, self::filesOf('bbbb')));

        $again = $this->dispatch(
            new CreatePublicationVersionCommand($actorId, 0, self::filesOf('aaaa')),
        )->selectedDigest->get();

        $this->assertSame($first, $again);
        $this->assertDatabaseCount('publication_versions', 2);
    }

    public function test_two_deliveries_that_end_in_reverse_keep_the_newest_and_make_no_version_for_the_late_one(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $actorId = $this->actor()->actorId();

        $this->dispatch(new PublishAgentFilesCommand([$actorId]));
        $this->dispatch(new PublishAgentFilesCommand([$actorId]));

        $newest = $this->dispatch(
            new CreatePublicationVersionCommand($actorId, 2, self::filesOf('cccc')),
        )->selectedDigest->get();

        $late = $this->dispatch(
            new CreatePublicationVersionCommand($actorId, 1, self::filesOf('bbbb')),
        )->selectedDigest->get();

        $this->assertSame($newest, $late);
        $this->assertDatabaseCount('publication_versions', 1);
    }

    /**
     * How many records the table holds.
     */
    private function tableSizeOf(string $table): int
    {
        return DB::table($table)->count();
    }

    /**
     * One AGENTS.md whose text has the digest.
     */
    private static function filesOf(string $digest): CreatePublicationVersionData
    {
        return CreatePublicationVersionData::new([
            [
                'destination' => 'program_home/AGENTS.md',
                'digest' => $digest,
                'bytes' => 4,
            ],
        ]);
    }
}
