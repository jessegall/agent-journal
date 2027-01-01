<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Domain\Artifacts\Dto\ReleaseFrame;
use Domain\Artifacts\Dto\ReleaseOutcome;
use Domain\Artifacts\Dto\ReleasePlay;
use Domain\Artifacts\Dto\ReleaseScreen;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\ReleaseFault;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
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
        private ReleaseRules $rules,
        private StillScreenMaker $stills,
    ) {}

    /**
     * The files of the copy, made of the finished screens; only those not kept from an earlier copy are written, and the
     * folder of that run goes afterwards, always.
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

        // Taken before the container starts, so a writer that changes meanwhile keeps nothing under the new number.
        $number = $this->rules->number();
        $keys = array_map(self::keyOf(?, $number), $frames);

        try {
            foreach ($this->write($release->artifact_id, $this->missing($release->artifact_id, $frames, $keys)) as $fault) {
                return $this->given($release->id, $fault);
            }

            $outcome = $this->assemble($release, $frames, $keys, $this->playingFileOf($screens));

            if ($outcome->fault->isEmpty()) {
                $this->releases->keepOnly($release->artifact_id, $keys);
            }

            return $outcome;
        } catch (ErrorException $failure) {
            $this->log->warning($failure->getMessage(), [RecordSystemLogEntryData::COULD_NOT_WORK => true]);

            return $this->given($release->id, ReleaseFault::NoRoom);
        }
    }

    /**
     * The key a public file is kept under: all that it is written from.
     */
    private static function keyOf(ReleaseFrame $frame, string $number): string
    {
        return hash('sha256', $number.':'.$frame->screen->file_digest->get().':'.$frame->width);
    }

    /**
     * The frames that have no kept file, each key once.
     *
     * @param  string  $artifactId
     * @param  list<ReleaseFrame>  $frames
     * @param  list<string>  $keys
     * @return array<string, ReleaseFrame>
     */
    private function missing(string $artifactId, array $frames, array $keys): array
    {
        $missing = [];

        foreach ($frames as $at => $frame) {
            if ($this->releases->keptPage($artifactId, $keys[$at])->isEmpty()) {
                $missing[$keys[$at]] = $frame;
            }
        }

        return $missing;
    }

    /**
     * Writes the frames in the container and keeps each file that passes; the fault of the first that does not.
     *
     * @param  string  $artifactId
     * @param  array<string, ReleaseFrame>  $frames  by their keys
     * @return Option<ReleaseFault>
     */
    private function write(string $artifactId, array $frames): Option
    {
        if ($frames === []) {
            return new None();
        }

        $run = (string) Str::ulid();
        $folder = $this->container->root().'/'.$run;

        try {
            $this->prepare($folder, array_values($frames));

            $environment = new EnvironmentVariableBag()->with('PROGRAM', 'release');

            if (! $this->container->runs($run, array_values($frames), $environment)) {
                return new Some(ReleaseFault::NotMade);
            }

            foreach (array_keys($frames) as $at => $key) {
                foreach ($this->keepWritten($artifactId, $key, "{$folder}/out/".($at + 1)) as $fault) {
                    return new Some($fault);
                }
            }

            return new None();
        } finally {
            $this->files->deleteDirectory($folder);
        }
    }

    /**
     * Each file the copy has, with the screen it is made of, its caption and its size.
     *
     * @param  ArtifactType  $type
     * @param  list<ArtifactScreen>  $screens
     * @return list<ReleaseFrame>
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
                $frames[] = new ReleaseFrame($screen, $caption, $width, $height);
            }
        }

        return $frames;
    }

    /**
     * @param  string  $folder
     * @param  list<ReleaseFrame>  $frames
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

            $this->files->put($folder.'/in/'.$name, $this->artifacts->read($frame->screen->file_digest->get()));

            $job['screens'][] = [
                'file' => $name,
                'width' => $frame->width,
            ];
        }

        $this->files->put($folder.'/in/screens.json', json_encode($job, JSON_THROW_ON_ERROR));
    }

    /**
     * Checks what the writer left of one file and keeps it; the fault when it does not pass.
     *
     * @param  string  $artifactId
     * @param  string  $key
     * @param  string  $path  the path of the files of the writer, without their endings
     * @return Option<ReleaseFault>
     */
    private function keepWritten(string $artifactId, string $key, string $path): Option
    {
        $result = $this->resultOf($path.'.json');
        $reason = NotShownReason::tryFrom((string) data_get($result, 'reason'));

        if ($reason !== null) {
            $fault = $reason === NotShownReason::FileTooLarge ? ReleaseFault::TooLarge : ReleaseFault::NotCertain;

            return new Some($fault);
        }

        if (! $this->container->isPlainFile($path.'.html', self::FILE_LIMIT)
            || ! $this->container->isPlainFile($path.'.words', self::WORDS_LIMIT)) {
            return new Some(ReleaseFault::NotCertain);
        }

        $html = $this->files->get($path.'.html');

        if (data_get($result, 'length') !== strlen($html) || data_get($result, 'digest') !== hash('sha256', $html)
            || ! $this->check->passes($html)) {
            return new Some(ReleaseFault::NotCertain);
        }

        $this->releases->keep($artifactId, $key, $html, $this->files->get($path.'.words'));

        return new None();
    }

    /**
     * Puts the kept files of the frames in the folder of the copy, in one step, when they all pass and fit.
     *
     * @param  ArtifactRelease  $release
     * @param  list<ReleaseFrame>  $frames
     * @param  list<string>  $keys
     * @param  Option<string>  $playing  the playing file of the copy, when it has one
     * @return ReleaseOutcome
     */
    private function assemble(
        ArtifactRelease $release,
        array $frames,
        array $keys,
        Option $playing = new None(),
    ): ReleaseOutcome
    {
        $screens = [];
        $bytes = 0;

        foreach ($frames as $at => $frame) {
            $position = $at + 1;
            $html = $this->releases->keptPage($release->artifact_id, $keys[$at]);
            $words = $this->releases->keptWords($release->artifact_id, $keys[$at]);

            // The check may be stricter than when the file was kept.
            if ($html->isEmpty() || $words->isEmpty() || ! $this->check->passes($html->get())) {
                return $this->given($release->id, ReleaseFault::NotCertain);
            }

            $length = strlen($html->get());
            $bytes += $length;

            if ($bytes > ArtifactRelease::BYTE_LIMIT) {
                return $this->given($release->id, ReleaseFault::TooLarge);
            }

            if (! $this->isStaged($release->id, $position, $html->get(), $words->get())) {
                return $this->given($release->id, ReleaseFault::NoRoom);
            }

            $screens[] = new ReleaseScreen(
                $position,
                $frame->caption,
                $frame->width,
                $frame->height,
                $length,
                hash('sha256', $html->get()),
            );
        }

        foreach ($playing as $file) {
            if (! $this->releases->stage($release->id, ReleaseDisk::PLAY, $file)) {
                return $this->given($release->id, ReleaseFault::NoRoom);
            }
        }

        if (! $this->releases->publish($release->id)) {
            return $this->given($release->id, ReleaseFault::NoRoom);
        }

        return new ReleaseOutcome($screens, play: $playing->map(ReleasePlay::of(...)));
    }

    /**
     * The playing file of the version of the screens; none when it has nothing to play or none could be written.
     *
     * @param  list<ArtifactScreen>  $screens
     * @return Option<string>
     */
    private function playingFileOf(array $screens): Option
    {
        $version = ArtifactVersion::queryUnder(Artifact::query())->whereKey($screens[0]->version_id)->first();

        if ($version === null || ! $version->isInteractive()) {
            return new None();
        }

        return $this->stills->publicPlayingFile($version->id, $screens);
    }

    /**
     * Whether the file and its words were both put aside for the release.
     *
     * @param  string  $releaseId
     * @param  int  $position
     * @param  string  $html
     * @param  string  $words
     * @return bool
     */
    private function isStaged(string $releaseId, int $position, string $html, string $words): bool
    {
        return $this->releases->stage($releaseId, (string) $position, $html)
            && $this->releases->stage($releaseId, "{$position}.words", $words);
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
