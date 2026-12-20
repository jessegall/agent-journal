<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Publishing\PublishedFileReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\DB;

#[EngineTest(AgentPublication::class)]
final class AgentPublicationTest extends EngineTestCase
{
    public function test_the_numbers_shown_take_one_read_of_the_version_in_use_and_one_of_the_newest(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, self::filesOf('aaaa')));
        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, self::filesOf('bbbb')));

        $publication = AgentPublication::query()->forActor($actorId)->firstOrFail();

        DB::enableQueryLog();

        $inUse = $publication->numberInUse();
        $waiting = $publication->waitingNumber($inUse);

        $this->assertCount(2, DB::getQueryLog());
        $this->assertSame(2, $inUse->get());
        $this->assertTrue($waiting->isEmpty());
    }

    public function test_the_files_in_use_come_from_one_read_and_none_before_a_version_is_selected(): void
    {
        $actorId = $this->actor()->actorId();
        $reader = $this->app->make(PublishedFileReader::class);

        $this->assertTrue($reader->snapshotInUse($actorId)->isEmpty());

        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, self::filesOf('aaaa')));

        $files = $reader->snapshotInUse($actorId)->get();
        $actual = array_map(static fn ($file): string => $file->destination, $files);

        $this->assertSame(
            ['driver_home/AGENTS.md'],
            $actual,
        );
    }

    /**
     * One AGENTS.md whose text has the digest.
     */
    private static function filesOf(string $digest): CreatePublicationVersionData
    {
        return CreatePublicationVersionData::new([
            [
                'destination' => 'driver_home/AGENTS.md',
                'digest' => $digest,
                'bytes' => 4,
            ],
        ]);
    }
}
