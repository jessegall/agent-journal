<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

#[EngineTest(CreatePublicationVersionCommand::class)]
final class CreatePublicationVersionTest extends EngineTestCase
{
    public function test_the_same_files_keep_their_version_and_a_changed_file_makes_the_next(): void
    {
        $actorId = $this->actor()->getKey();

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

        $actorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, self::filesOf('aaaa')))->selectedDigest;

        $this->dispatch(new PublishAgentFilesCommand([$actorId]));

        $late = $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, self::filesOf('bbbb')))->selectedDigest;
        $newest = $this->dispatch(new CreatePublicationVersionCommand($actorId, 1, self::filesOf('cccc')))->selectedDigest;

        $this->assertEquals($first, $late);
        $this->assertNotEquals($first, $newest);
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
        return CreatePublicationVersionData::from([
            'files' => [
                [
                    'destination' => 'program_home/AGENTS.md',
                    'digest' => $digest,
                    'bytes' => 4,
                ],
            ],
        ]);
    }
}
