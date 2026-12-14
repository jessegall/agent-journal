<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerFilePublisher;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Dtos\AgentFile;
use App\Engine\Publishing\Dtos\PublicationPath;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

#[Tests(DockerFilePublisher::class)]
final class DockerFilePublisherTest extends EngineTestCase
{
    public function test_a_written_version_is_read_only_once_it_is_selected_and_the_one_before_stays(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $actorId = $this->actor()->getKey();
        $publisher = $this->app->make(FilePublisher::class);
        $folder = $publisher->folderOf($actorId);

        $publisher->write($actorId, 'aaaa', [self::agentsFile('first')]);
        $publisher->select($actorId, 'aaaa');
        $publisher->write($actorId, 'bbbb', [self::agentsFile('second')]);

        $beforeSelect = File::get("{$folder}/current/AGENTS.md");

        $publisher->select($actorId, 'bbbb');

        $afterSelect = File::get("{$folder}/current/AGENTS.md");
        $keptText = File::get("{$folder}/versions/aaaa/AGENTS.md");

        File::deleteDirectory($root);

        $this->assertSame("{$root}/{$actorId}", $folder);
        $this->assertSame('first', $beforeSelect);
        $this->assertSame('second', $afterSelect);
        $this->assertSame('first', $keptText);
    }

    /**
     * An AGENTS.md of the text.
     */
    private static function agentsFile(string $text): AgentFile
    {
        return AgentFile::of(PublicationPath::of(PublicationRoot::ProgramHome, 'AGENTS.md'), $text, PublicationMode::Automatically);
    }
}
