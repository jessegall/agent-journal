<?php

declare(strict_types=1);

namespace Domain\Screenshots\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\Container;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Docker\ImageBuildLog;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Screenshots\Support\BrowserImage;
use Illuminate\Support\Facades\File;

/**
 * Stands in for Docker: it holds the browser's image or not, and prints a line with a picture for each shot of a run.
 */
trait FakesBrowser
{
    /**
     * @var list<ShortLivedContainer>
     */
    private array $browserRuns = [];

    /**
     * @var list<ContainerStart>
     */
    private array $gateStarts = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $browserShots = [];

    /**
     * @var array<string, mixed>
     */
    private array $browserReport = [];

    private bool $takesPictures = true;

    private string $picture = '';

    /**
     * @var list<ContainerSummary>
     */
    private array $runningContainers = [];

    private function fakeBrowser(bool $isInstalled = true): string
    {
        $work = sys_get_temp_dir().'/screenshot-work-'.bin2hex(random_bytes(6));

        config(['filesystems.disks.screenshot-work.root' => $work]);

        File::ensureDirectoryExists($work);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($work));

        $this->picture = self::pictureOfSize(4, 3);

        $held = ImageInspection::from([
            'Id' => 'sha256:browser',
            'Os' => 'linux',
            'Architecture' => 'arm64',
            'Config' => [],
            'RootFS' => [],
        ]);

        if ($isInstalled) {
            $image = new DockerImage(BrowserImage::NAME, base_path(BrowserImage::DOCKERFILE));

            $this->app->make(ImageBuildLog::class)->note($image, $held);
        }

        $docker = $this->createStub(DockerService::class);
        $docker->method('inspectImage')->willReturn($isInstalled ? new Some($held) : new None());
        $docker->method('containers')->willReturnCallback(fn (): array => $this->runningContainers);
        $docker->method('inspectNamed')->willReturnCallback($this->inspectionOf(...));
        $docker->method('withTemporaryContainer')->willReturnCallback($this->withGate(...));

        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(function (ShortLivedContainer $container) use ($work): ContainerResult {
            $this->browserRuns[] = $container;

            $folder = File::directories($work)[0];
            $this->browserShots = File::json("{$folder}/in/job.json")['shots'];
            $printed = '';

            foreach (array_keys($this->browserShots) as $number) {
                $line = [
                    'shot' => $number,
                    'report' => $this->browserReport,
                ];

                if ($this->takesPictures) {
                    $line['png'] = base64_encode($this->picture);
                }

                $printed .= json_encode($line)."\n";
            }

            return new ContainerResult(new Some(0), $printed);
        });

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        return $work;
    }

    /**
     * Starts the gate for the duration of the browser run.
     *
     * @param  Closure(Container): string  $work
     */
    private function withGate(ContainerStart $start, Closure $work): string
    {
        $this->gateStarts[] = $start;

        return $work(new Container('gate', $start->name));
    }

    /**
     * The smallest PNG header that says it is so wide and high.
     */
    private static function pictureOfSize(int $width, int $height): string
    {
        return "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0).pack('N', 0);
    }

    /**
     * The running container of the id, as Docker reports one of those that run.
     */
    private function inspectionOf(string $id): Option
    {
        foreach ($this->runningContainers as $container) {
            if ($container->id === $id) {
                return new Some(ContainerInspection::from([
                    'Id' => $id,
                    'State' => [
                        'Running' => true,
                        'ExitCode' => 0,
                        'Status' => 'running',
                        'StartedAt' => '2026-12-31T08:00:00Z',
                        'FinishedAt' => '0001-01-01T00:00:00Z',
                        'OOMKilled' => false,
                    ],
                    'Config' => ['Image' => 'journal-agent', 'Labels' => $container->labels],
                ]));
            }
        }

        return new None();
    }
}
