<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerFilePublisher;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\PublishedFileData;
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
    public function test_a_version_is_written_whole_before_the_agents_current_link_points_at_it(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $actor = $this->actor();
        $publisher = $this->app->make(FilePublisher::class);

        $folder = $this->publish($publisher, $actor->getKey(), 'first');
        $firstText = File::get("{$folder}/current/AGENTS.md");

        $this->publish($publisher, $actor->getKey(), 'second');

        $secondText = File::get("{$folder}/current/AGENTS.md");
        $keptText = File::get("{$folder}/versions/1/AGENTS.md");

        File::deleteDirectory($root);

        $this->assertSame("{$root}/{$actor->getKey()}", $folder);
        $this->assertSame('first', $firstText);
        $this->assertSame('second', $secondText);
        $this->assertSame('first', $keptText);
    }

    /**
     * Keeps a version with one AGENTS.md of the text and installs it, giving the folder the container mounts.
     */
    private function publish(FilePublisher $publisher, string $actorId, string $text): string
    {
        $file = AgentFile::of(PublicationPath::of(PublicationRoot::ProgramHome, 'AGENTS.md'), $text, PublicationMode::Automatically);
        $data = CreatePublicationVersionData::from(['files' => [PublishedFileData::fromAgentFile($file)]]);
        $version = $this->dispatch(new CreatePublicationVersionCommand($actorId, $data));

        return $publisher->install($actorId, $version, [$file]);
    }
}
