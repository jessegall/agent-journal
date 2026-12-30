<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Options\Some;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Domain\Artifacts\Dto\ReleaseOutcome;
use Domain\Artifacts\Dto\ReleaseScreen;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\ReleaseFault;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Still\NotShownReason;
use ErrorException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * Makes the public files of a version from its finished screens in the closed container, checks what comes back and puts
 * the whole copy in its folder at once.
 */
final readonly class ReleaseMaker
{
    private const int FILES_LIMIT = 60;

    private const int FILE_LIMIT = 5 * 1024 * 1024;

    private const int WORDS_LIMIT = 8 * 1024 * 1024;

    private const int RESULT_LIMIT = 64 * 1024;

    /**
     * The sizes a report is shown in: that of a phone and that of a desktop.
     */
    private const array REPORT_SIZES = [[390, 844], [960, 900]];

    /**
     * The height of the frame of a screen that is as high as its words.
     */
    private const int OPEN_HEIGHT = 900;

    public function __construct(
        private StillContainer $container,
        private Filesystem $files,
        private ArtifactDisk $artifacts,
        private ReleaseDisk $releases,
        private ScreenBytesCheck $check,
        private LoggerInterface $log,
    ) {}

    /**
     * The files of the copy, made of the finished screens; the folder of the run goes afterwards, always.
     *
     * @param  ArtifactRelease  $release
     * @param  list<ArtifactScreen>  $screens  each of them shown
     * @return ReleaseOutcome
     */
    public function make(ArtifactRelease $release, array $screens): ReleaseOutcome
    {
        $frames = $this->framesOf($release->type, $screens);

        if ($frames === [] || count($frames) > self::FILES_LIMIT) {
            return $this->failed(ReleaseFault::TooLarge);
        }

        $run = (string) Str::ulid();
        $folder = $this->container->root().'/'.$run;

        try {
            $this->prepare($folder, $frames);

            $environment = new EnvironmentVariableBag()->with('PROGRAM', 'release');

            if (! $this->container->runs($run, $frames, $environment)) {
                return $this->failed(ReleaseFault::NotMade);
            }

            return $this->kept($release->id, $folder, $frames);
        } catch (ErrorException $failure) {
            $this->log->warning($failure->getMessage(), [RecordSystemLogEntryData::COULD_NOT_WORK => true]);

            $this->releases->remove($release->id);

            return $this->failed(ReleaseFault::NoRoom);
        } finally {
            $this->files->deleteDirectory($folder);
        }
    }

    /**
     * Each file the copy has, with the screen it is made of, its caption and its size.
     *
     * @param  ArtifactType  $type
     * @param  list<ArtifactScreen>  $screens
     * @return list<array{screen: ArtifactScreen, caption: string, width: int, height: int}>
     */
    private function framesOf(ArtifactType $type, array $screens): array
    {
        $frames = [];

        foreach ($screens as $at => $screen) {
            $number = __('artifacts.release.screen', ['number' => $at + 1]);
            $caption = ReleaseLabel::orElse($screen->title, $number);

            $sizes = $type->is(ArtifactType::Report)
                ? self::REPORT_SIZES
                : [[$screen->width, $screen->height ?: self::OPEN_HEIGHT]];

            foreach ($sizes as [$width, $height]) {
                $frames[] = [
                    'screen' => $screen,
                    'caption' => $caption,
                    'width' => $width,
                    'height' => $height,
                ];
            }
        }

        return $frames;
    }

    /**
     * @param  string  $folder
     * @param  list<array{screen: ArtifactScreen, caption: string, width: int, height: int}>  $frames
     * @return void
     */
    private function prepare(string $folder, array $frames): void
    {
        $job = ['screens' => []];

        $this->files->ensureDirectoryExists($folder.'/in');
        $this->files->ensureDirectoryExists($folder.'/out');

        $this->files->chmod($folder.'/out', 0o777);

        foreach ($frames as $at => $frame) {
            $name = ($at + 1).'.html';

            $this->files->put($folder.'/in/'.$name, $this->artifacts->read($frame['screen']->file_digest->get()));

            $job['screens'][] = [
                'file' => $name,
                'width' => $frame['width'],
            ];
        }

        $this->files->put($folder.'/in/screens.json', json_encode($job, JSON_THROW_ON_ERROR));
    }

    /**
     * Checks each file that came back and moves the copy to its place when every one of them passes.
     *
     * @param  string  $releaseId
     * @param  string  $folder
     * @param  list<array{screen: ArtifactScreen, caption: string, width: int, height: int}>  $frames
     * @return ReleaseOutcome
     */
    private function kept(string $releaseId, string $folder, array $frames): ReleaseOutcome
    {
        $screens = [];
        $bytes = 0;

        foreach ($frames as $at => $frame) {
            $position = $at + 1;
            $result = $this->resultOf("{$folder}/out/{$position}.json");
            $reason = NotShownReason::tryFrom((string) data_get($result, 'reason'));

            if ($reason !== null) {
                $fault = $reason === NotShownReason::FileTooLarge ? ReleaseFault::TooLarge : ReleaseFault::NotCertain;

                return $this->given($releaseId, $fault);
            }

            $path = "{$folder}/out/{$position}";

            if (! $this->container->isPlainFile($path.'.html', self::FILE_LIMIT)
                || ! $this->container->isPlainFile($path.'.words', self::WORDS_LIMIT)) {
                return $this->given($releaseId, ReleaseFault::NotCertain);
            }

            $html = $this->files->get($path.'.html');
            $digest = hash('sha256', $html);

            if (($result['length'] ?? 0) !== strlen($html) || data_get($result, 'digest') !== $digest
                || ! $this->check->passes($html)) {
                return $this->given($releaseId, ReleaseFault::NotCertain);
            }

            $bytes += strlen($html);

            if ($bytes > ArtifactRelease::BYTE_LIMIT) {
                return $this->given($releaseId, ReleaseFault::TooLarge);
            }

            if (! $this->isStaged($releaseId, $position, $html, $path)) {
                return $this->given($releaseId, ReleaseFault::NoRoom);
            }

            $screens[] = new ReleaseScreen(
                $position,
                $frame['caption'],
                $frame['width'],
                $frame['height'],
                strlen($html),
                $digest,
            );
        }

        if (! $this->releases->publish($releaseId)) {
            return $this->given($releaseId, ReleaseFault::NoRoom);
        }

        return new ReleaseOutcome($screens);
    }

    /**
     * Whether the file and its words were both put aside for the release.
     *
     * @param  string  $releaseId
     * @param  int  $position
     * @param  string  $html
     * @param  string  $path
     * @return bool
     */
    private function isStaged(string $releaseId, int $position, string $html, string $path): bool
    {
        return $this->releases->stage($releaseId, (string) $position, $html)
            && $this->releases->stage($releaseId, "{$position}.words", $this->files->get($path.'.words'));
    }

    /**
     * What the writer noted of a file.
     *
     * @param  string  $path
     * @return array<mixed>
     */
    private function resultOf(string $path): array
    {
        if (! $this->container->isPlainFile($path, self::RESULT_LIMIT)) {
            return [];
        }

        $result = json_decode($this->files->get($path), true);

        if (is_array($result)) {
            return $result;
        }

        return [];
    }

    /**
     * Throws away what was filled and says why.
     */
    private function given(string $releaseId, ReleaseFault $fault): ReleaseOutcome
    {
        $this->releases->remove($releaseId);

        return $this->failed($fault);
    }

    /**
     * The outcome of a release with this fault.
     */
    private function failed(ReleaseFault $fault): ReleaseOutcome
    {
        return new ReleaseOutcome(fault: new Some($fault));
    }
}
