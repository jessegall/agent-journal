<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Extensions\Commands\FetchExtension\FetchExtensionCommand;
use App\Engine\Extensions\Data\FetchExtensionData;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Jobs\FetchExtension;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\Exceptions\RepositoryLinkRefused;
use App\Engine\Options\Some;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FetchExtensionCommand::class)]
final class FetchExtensionCommandTest extends EngineTestCase
{
    private const string COMMIT = '0123456789012345678901234567890123456789';

    public function test_the_fetch_waits_for_the_queue(): void
    {
        Queue::fake([FetchExtension::class]);

        $this->fetch('acme/box-labels');

        Queue::assertPushed(FetchExtension::class);
        $this->assertSame(0, Extension::query()->count());
    }

    public function test_the_newest_release_is_kept_with_what_the_look_gave(): void
    {
        $this->repositoryHolds(SmallPackage::files(files: ['replaces/a.vue' => '']));

        $this->fetchAndRun('acme/box-labels');

        $extension = Extension::query()->sole();
        $version = ExtensionVersion::query()->sole();

        $this->assertSame(['acme/box-labels', 'box-labels'], [$extension->package, $extension->key]);
        $this->assertSame('https://github.com/acme/box-labels', $extension->address);
        $this->assertSame(['v1.2.0', self::COMMIT], [$version->version, $version->commit]);
        $this->assertCount(1, $version->refusalList());
        $this->assertArrayHasKey('composer.json', ExtensionFiles::unpack($version->files));
    }

    public function test_the_same_files_looked_at_twice_are_one_version(): void
    {
        $this->repositoryHolds(SmallPackage::files());

        $this->fetchAndRun('acme/box-labels');
        $this->fetchAndRun('acme/box-labels');

        $this->assertSame(1, ExtensionVersion::query()->count());
    }

    #[TestWith(['https://KEY@git.example.com/a/b'])]
    #[TestWith(['not a link'])]
    public function test_a_link_that_cannot_be_read_is_refused_at_once(string $link): void
    {
        $this->expectException(RepositoryLinkRefused::class);

        $this->fetch($link);
    }

    /**
     * Has every container answer with one release tag and the files.
     *
     * @param  array<string, string>  $files
     */
    private function repositoryHolds(array $files): void
    {
        $lines = array_map(
            static fn (string $path, string $contents): string => "file\t{$path}\t".base64_encode($contents),
            array_keys($files),
            $files,
        );
        $tree = implode("\n", ["commit\t".self::COMMIT, ...$lines, "result\tstaged", '']);
        $tags = self::COMMIT."\trefs/tags/v1.2.0\nresult\ttags\n";
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            static fn (ShortLivedContainer $container): ContainerResult => new ContainerResult(
                new Some(0),
                $container->start->environment->has('LIST_TAGS') ? $tags : $tree,
            ),
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }

    private function fetch(string $link): void
    {
        $this->actor();
        $this->dispatch(new FetchExtensionCommand(new FetchExtensionData($link)));
    }

    /**
     * Fetches the link and runs the job it leaves on the queue.
     */
    private function fetchAndRun(string $link): void
    {
        Queue::fake([FetchExtension::class]);

        $this->fetch($link);

        foreach (Queue::pushed(FetchExtension::class) as $job) {
            $this->app->make(Dispatcher::class)->dispatchSync($job);
        }
    }
}
