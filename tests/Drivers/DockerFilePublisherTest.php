<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerFilePublisher;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockerFilePublisher::class)]
final class DockerFilePublisherTest extends EngineTestCase
{
    public function test_a_written_version_is_read_only_once_it_is_selected_and_the_one_before_stays(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $actorId = $this->actor()->actorId();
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

    public function test_versions_older_than_the_one_before_go_unless_they_were_just_written(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $actorId = $this->actor()->actorId();
        $publisher = $this->app->make(FilePublisher::class);

        foreach (['aaaa', 'bbbb', 'cccc'] as $digest) {
            $publisher->write($actorId, $digest, [self::agentsFile($digest)]);
            $publisher->select($actorId, $digest);
        }

        $justWritten = File::directories("{$root}/{$actorId}/versions");

        foreach ($justWritten as $version) {
            touch($version, now()->subDay()->getTimestamp());
        }

        $publisher->write($actorId, 'aaaa', [self::agentsFile('aaaa')]);
        $publisher->write($actorId, 'dddd', [self::agentsFile('dddd')]);
        $publisher->select($actorId, 'dddd');

        $names = array_map(basename(...), File::directories("{$root}/{$actorId}/versions"));

        File::deleteDirectory($root);

        $this->assertCount(3, $justWritten);
        $this->assertSame(['aaaa', 'cccc', 'dddd'], $names);
    }

    /**
     * An AGENTS.md of the text.
     */
    private static function agentsFile(string $text): AgentFile
    {
        return AgentFile::of(PublicationPath::of(PublicationRoot::DriverHome, 'AGENTS.md'), $text, PublicationMode::Automatically);
    }
}
