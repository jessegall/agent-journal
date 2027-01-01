<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\Some;
use Domain\Artifacts\Release\ReleaseRun;
use Domain\Artifacts\Still\PlayRun;
use Domain\Artifacts\Still\PlayShell;
use Domain\Artifacts\Still\ScreenMode;
use Domain\Artifacts\Still\ScreenRun;
use Domain\Artifacts\Still\ScreenShell;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Stands in for the container that writes still screens: it runs the writer here on the folder of the run, counts each
 * start and can spoil what comes back.
 */
trait FakesStillContainer
{
    /**
     * @var list<ShortLivedContainer>
     */
    private array $containers = [];

    /**
     * @var list<int> the bytes each container was handed
     */
    private array $handedBytes = [];

    /**
     * @var (callable(string): void)|null
     */
    private $spoil = null;

    private int $exitCode = 0;

    private function fakeStillContainer(): void
    {
        $work = sys_get_temp_dir().'/artifact-work-'.bin2hex(random_bytes(6));

        config(['filesystems.disks.artifact-work.root' => $work]);

        File::ensureDirectoryExists($work);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($work));

        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(function (ShortLivedContainer $container) use ($work): ContainerResult {
            $this->containers[] = $container;

            $folder = File::directories($work)[0];

            $this->handedBytes[] = array_sum(array_map(
                static fn (SplFileInfo $file): int => $file->getSize(),
                File::allFiles($folder.'/in'),
            ));

            foreach (range(1, (int) $container->start->environment->valueOf('SCREENS')->get()) as $number) {
                $shell = new ScreenShell(File::get(__DIR__.'/../../resources/still/shell.html'));
                $program = $container->start->environment->valueOf('PROGRAM')->getOrElse('');
                $contentOf = static fn (string $file): string => (string) file_get_contents($folder.'/in/'.$file);

                if ($program === 'play' || $program === 'play-public') {
                    $playShell = new PlayShell(
                        File::get(__DIR__."/../../resources/still/{$program}.html"),
                        File::get(__DIR__."/../../resources/still/{$program}.js"),
                    );
                    $mode = $program === 'play' ? ScreenMode::Playing : ScreenMode::Published;

                    $page = new PlayRun($shell, $playShell, $mode)->run($contentOf);
                } else {
                    $writer = $program === 'release' ? new ReleaseRun($shell) : new ScreenRun($shell);
                    $page = $writer->run($contentOf, $number);
                }

                $names = ["{$folder}/out/{$number}.html", "{$folder}/out/{$number}.words"];

                foreach ($page->files as $at => $file) {
                    file_put_contents($names[$at], $file);
                }

                file_put_contents("{$folder}/out/{$number}.json", $page->report);
            }

            if ($this->spoil !== null) {
                ($this->spoil)($folder.'/out');
            }

            return new ContainerResult(new Some($this->exitCode), '');
        });

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }
}
