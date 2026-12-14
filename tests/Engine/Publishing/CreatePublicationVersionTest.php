<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(CreatePublicationVersionCommand::class)]
final class CreatePublicationVersionTest extends EngineTestCase
{
    public function test_the_same_files_keep_their_version_and_a_changed_file_makes_the_next(): void
    {
        $actor = $this->actor();

        $first = $this->dispatch(new CreatePublicationVersionCommand($actor->getKey(), self::filesOf('aaaa')));
        $again = $this->dispatch(new CreatePublicationVersionCommand($actor->getKey(), self::filesOf('aaaa')));
        $changed = $this->dispatch(new CreatePublicationVersionCommand($actor->getKey(), self::filesOf('bbbb')));

        $this->assertSame(1, $first->number);
        $this->assertSame($first->id, $again->id);
        $this->assertSame(2, $changed->number);
        $this->assertDatabaseCount('agent_publications', 1);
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
