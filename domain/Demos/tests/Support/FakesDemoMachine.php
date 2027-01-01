<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Support;

use App\Engine\Docker\Contracts\DiskSpaceReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\Container;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Demos\Support\DemoRuntime;
use Domain\Projects\Contracts\CommitExporter;
use Domain\Projects\Dto\CommitExport;
use Domain\Projects\Enums\CommitExportOutcome;
use GuzzleHttp\Psr7;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Override;

/**
 * Stands in for the agents' Docker and the project's Git: it holds the demo image, records containers and writes the
 * files of the commit asked for.
 */
trait FakesDemoMachine
{
    /**
     * @var list<ContainerStart>
     */
    private array $startedContainers = [];

    /**
     * @var list<string>
     */
    private array $removedContainers = [];

    /**
     * @var array<string, string>
     */
    private array $commitFiles = [];

    private CommitExportOutcome $commitOutcome = CommitExportOutcome::Exported;

    private string $limits = "50000 100000\n536870912\n256\n0\n";

    private bool $hasImage = true;

    private string $demoFolder = '';

    /**
     * @var array<string, int>  the status Docker answers for a container, by its id
     */
    private array $containerFaults = [];

    private function fakeDemoMachine(): void
    {
        $this->demoFolder = sys_get_temp_dir().'/demos-'.bin2hex(random_bytes(6));

        config([
            'demos.sources_folder' => "{$this->demoFolder}/sources",
            'demos.sockets_folder' => "{$this->demoFolder}/sockets",
        ]);

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->demoFolder));

        $this->commitFiles = [
            'Dockerfile' => 'FROM '.DemoRuntime::IMAGE."\nCOPY . /app\nCMD [\"node\", \"/app/shop.js\"]\n",
            'shop.js' => 'require("http")',
        ];

        Http::fake(['demo/*' => Http::response('shop')]);

        $image = ImageInspection::from([
            'Id' => 'sha256:node',
            'Os' => 'linux',
            'Architecture' => 'arm64',
            'Config' => [],
            'RootFS' => [],
        ]);

        $docker = $this->createStub(DockerService::class);

        $docker->method('inspectImage')->willReturnCallback(fn (): Option => Option::when($this->hasImage, $image));

        $docker->method('startContainer')->willReturnCallback(function (ContainerStart $start): Container {
            $this->startedContainers[] = $start;

            return new Container('container-'.count($this->startedContainers), $start->name);
        });

        $docker->method('removeContainer')->willReturnCallback(function (string $id): void {
            $this->removedContainers[] = $id;
        });

        $docker->method('isRunning')->willReturnCallback(function (string $id): bool {
            if (isset($this->containerFaults[$id])) {
                throw new RequestException(new Response(new Psr7\Response($this->containerFaults[$id])));
            }

            return true;
        });
        $docker->method('recentLogsOf')->willReturn('');

        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('probeImage')->willReturnCallback(
            function (ContainerStart $start, int $seconds, Closure $receive): Option {
                $receive($this->limits);

                return new Some(0);
            },
        );

        $disks = $this->createStub(DiskSpaceReader::class);

        $disks->method('read')->willReturn(new DiskSpace(100 * 1024 ** 3, 50 * 1024 ** 3));

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(ShortLivedContainerRunner::class, $containers);
        $this->app->instance(DiskSpaceReader::class, $disks);
        $this->app->instance(CommitExporter::class, $this->exporter());
    }

    private function exporter(): CommitExporter
    {
        return new class($this->writeCommit(?)) implements CommitExporter
        {
            public function __construct(private readonly Closure $write) {}

            #[Override]
            public function export(string $projectId, string $commit, string $folder): CommitExport
            {
                return ($this->write)($folder);
            }
        };
    }

    private function writeCommit(string $folder): CommitExport
    {
        if ($this->commitOutcome->is(CommitExportOutcome::UnsafePath)) {
            return new CommitExport($this->commitOutcome, refusedPath: new Some('link'));
        }

        if ($this->commitOutcome->isOneOf(CommitExportOutcome::MissingCommit, CommitExportOutcome::TooLarge)) {
            return new CommitExport($this->commitOutcome);
        }

        foreach ($this->commitFiles as $path => $contents) {
            File::ensureDirectoryExists(dirname("{$folder}/{$path}"));

            File::put("{$folder}/{$path}", $contents);
        }

        return new CommitExport($this->commitOutcome, 100);
    }
}
