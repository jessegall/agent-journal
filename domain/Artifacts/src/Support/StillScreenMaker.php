<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Options\Some;
use Domain\Artifacts\Dto\ScreenOutcome;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Enums\ScreenFault;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Still\LeftOut;
use Domain\Artifacts\Still\LeftOutReason;
use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\System\SystemTokens;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * Writes screens of one version in a container that sees only their files, and keeps what passes the check.
 */
final readonly class StillScreenMaker
{
    private const string IMAGE = 'journal-still-screens';

    private const string DOCKERFILE = 'domain/Artifacts/still.Dockerfile';

    private const int MEMORY_LIMIT = 512 * 1024 * 1024;

    private const int SCREEN_SECONDS = 10;

    private const int START_SECONDS = 20;

    private const int FILE_LIMIT = 5 * 1024 * 1024;

    private const int RESULT_LIMIT = 64 * 1024;

    /**
     * The stylesheet the journal writes of the values of a design system, under a name no file of an artifact takes.
     */
    private const string TOKEN_SHEET = 'journal-tokens.css';

    /**
     * Where the files of the design system of a design stand in the run, a folder no artifact names files in.
     */
    private const string SYSTEM_FOLDER = 'journal-system/';

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private Filesystem $files,
        private Repository $config,
        private ArtifactDisk $disk,
        private ScreenBytesCheck $check,
        private LoggerInterface $log,
    ) {}

    /**
     * What came of each screen; the folder of the run goes afterwards, always.
     *
     * @param  string  $versionId
     * @param  list<ArtifactScreen>  $screens
     * @return list<ScreenOutcome>
     */
    public function make(string $versionId, array $screens): array
    {
        $root = $this->config->string('filesystems.disks.artifact-work.root');
        $run = (string) Str::ulid();
        $folder = $root.'/'.$run;

        try {
            $this->prepare($folder, $versionId, $screens);

            if (! $this->ran($root, $run, count($screens))) {
                return $this->notMade($screens);
            }

            return array_map(
                fn (ArtifactScreen $screen, int $at): ScreenOutcome => $this->outcomeOf($screen, $folder, $at + 1),
                $screens,
                array_keys($screens),
            );
        } finally {
            $this->files->deleteDirectory($folder);
        }
    }

    /**
     * Writes what the container reads: the list of screens and each file they are made of.
     *
     * @param  string  $folder
     * @param  string  $versionId
     * @param  list<ArtifactScreen>  $screens
     */
    private function prepare(string $folder, string $versionId, array $screens): void
    {
        $version = ArtifactVersion::queryUnder(Artifact::query())->whereKey($versionId)->firstOrFail();
        $artifact = $version->root;
        $files = $artifact->filesAt($version->number);

        $job = [
            'screens' => [],
            'styles' => [],
            'parts' => [],
            'fonts' => [],
        ];

        $this->files->ensureDirectoryExists($folder.'/in');
        $this->files->ensureDirectoryExists($folder.'/out');

        $this->files->chmod($folder.'/out', 0o777);

        foreach ($files as $name => $file) {
            $this->files->ensureDirectoryExists(dirname($folder.'/in/'.$name));

            $this->files->put($folder.'/in/'.$name, $this->disk->read($file->digest));

            if ($file->type->is(ArtifactFileType::Tokens)) {
                $job['styles'] = [$this->tokenSheet($folder, $file->digest), ...$job['styles']];
            }

            if ($file->type->is(ArtifactFileType::Bundle)) {
                $job['styles'][] = $name;
            }

            if ($file->type->is(ArtifactFileType::Style)) {
                $job['styles'][] = $name;
            }

            if ($file->type->is(ArtifactFileType::Part)) {
                $job['parts'][basename($name, '.html')] = $name;
            }

            if ($file->type->is(ArtifactFileType::Font)) {
                $job['fonts'][$name] = $name;
            }
        }

        $this->addSystem($folder, $artifact, $job);

        foreach ($screens as $screen) {
            $job['screens'][] = [
                'file' => $artifact->type->sourceOfScreen($screen->name),
                'width' => $screen->width,
                'height' => $screen->height,
                'flows' => $artifact->type->isAsWideAsItsReader(),
            ];
        }

        $this->files->put($folder.'/in/screens.json', json_encode($job, JSON_THROW_ON_ERROR));
    }

    /**
     * Puts the values, the stylesheet and the fonts of the design system the artifact is made with before its own.
     *
     * @param  string  $folder
     * @param  Artifact  $artifact
     * @param  array{screens: list<mixed>, styles: list<string>, parts: array<string, string>, fonts: array<string, string>}  $job
     * @return void
     */
    private function addSystem(string $folder, Artifact $artifact, array &$job): void
    {
        $sheets = [];

        foreach ($artifact->systemFiles() as $name => $file) {
            $isUsed = in_array(
                $file->type,
                [ArtifactFileType::Tokens, ArtifactFileType::Bundle, ArtifactFileType::Font],
                true,
            );

            if (! $isUsed) {
                continue;
            }

            if ($file->type->is(ArtifactFileType::Tokens)) {
                $sheets = [$this->tokenSheet($folder, $file->digest), ...$sheets];

                continue;
            }

            $path = self::SYSTEM_FOLDER.$name;

            $this->files->ensureDirectoryExists(dirname($folder.'/in/'.$path));

            $this->files->put($folder.'/in/'.$path, $this->disk->read($file->digest));

            if ($file->type->is(ArtifactFileType::Bundle)) {
                $sheets[] = $path;
            } else {
                $job['fonts'][$name] ??= $path;
            }
        }

        $job['styles'] = [...$sheets, ...$job['styles']];
    }

    /**
     * Writes the values of a design system as a stylesheet of the run, and gives its name.
     */
    private function tokenSheet(string $folder, string $digest): string
    {
        $css = SystemTokens::read($this->disk->read($digest))
            ->map(static fn (SystemTokens $tokens): string => $tokens->css())
            ->getOrElse('');

        $this->files->put($folder.'/in/'.self::TOKEN_SHEET, $css);

        return self::TOKEN_SHEET;
    }

    /**
     * Whether the container ran to its end; false when it could not be built or did not.
     */
    private function ran(string $root, string $run, int $count): bool
    {
        $work = MountSource::of($root);

        $start = ContainerStart::shortLived(
            self::IMAGE,
            new EnvironmentVariableBag()->with('SCREENS', (string) $count),
            [$work->folder($run.'/in')->readOnlyAt('/in'), $work->folder($run.'/out')->mountAt('/out', false)],
        )->isolatedWithin(ContainerLimit::ofBytes(1, self::MEMORY_LIMIT));

        $secondsLimit = $count * self::SCREEN_SECONDS + self::START_SECONDS;

        try {
            $result = $this->containers->run(new ShortLivedContainer($start, $secondsLimit)->builtFrom(self::DOCKERFILE));
        } catch (ImageBuildFailed $failure) {
            $this->log->warning($failure->getMessage());

            return false;
        }

        return $result->hasExitedWith(0);
    }

    /**
     * Failures of the journal itself, which are tried again at the next publish.
     *
     * @param  list<ArtifactScreen>  $screens
     * @return list<ScreenOutcome>
     */
    private function notMade(array $screens): array
    {
        return array_map(fn (ArtifactScreen $screen): ScreenOutcome => new ScreenOutcome(
            $screen->id,
            0,
            isRemembered: false,
            reason: new Some(ScreenFault::NotMade->value),
        ), $screens);
    }

    /**
     * @param  ArtifactScreen  $screen
     * @param  string  $folder
     * @param  int  $number
     * @return ScreenOutcome
     */
    private function outcomeOf(ArtifactScreen $screen, string $folder, int $number): ScreenOutcome
    {
        $written = "{$folder}/out/{$number}.json";

        if (! $this->isPlainFile($written, self::RESULT_LIMIT)) {
            return $this->failed($screen, ScreenFault::Stopped->value, self::SCREEN_SECONDS * 1000);
        }

        $result = json_decode($this->files->get($written), true);
        $tookMs = is_array($result) && is_int($result['tookMs'] ?? null) ? max(0, $result['tookMs']) : 0;

        if (is_array($result) && is_string($result['reason'] ?? null)) {
            $reason = NotShownReason::tryFrom($result['reason']);

            return $this->failed($screen, $reason->value ?? ScreenFault::NotChecked->value, $tookMs);
        }

        $html = "{$folder}/out/{$number}.html";

        if (! is_array($result) || ! $this->isPlainFile($html, self::FILE_LIMIT)) {
            return $this->notChecked($screen, $tookMs);
        }

        return $this->keptOutcome($screen, $html, $result, $tookMs);
    }

    /**
     * @param  ArtifactScreen  $screen
     * @param  string  $path
     * @param  array<mixed>  $result
     * @param  int  $tookMs
     * @return ScreenOutcome
     */
    private function keptOutcome(ArtifactScreen $screen, string $path, array $result, int $tookMs): ScreenOutcome
    {
        $content = $this->files->get($path);
        $held = $this->disk->holdText($content, self::FILE_LIMIT, $screen->name);

        $isWhole = isset($result['length'], $result['digest'])
            && $result['length'] === $held->size
            && $result['digest'] === $held->digest;

        if (! $isWhole || ! $this->check->passes($content)) {
            $this->disk->discard($held);

            return $this->notChecked($screen, $tookMs);
        }

        $this->disk->keep($held);

        $more = is_int($result['more'] ?? null) ? max(0, $result['more']) : 0;

        return new ScreenOutcome(
            $screen->id,
            $tookMs,
            fileDigest: new Some($held->digest),
            fileSize: $held->size,
            leftOut: $this->leftOutOf($result['leftOut'] ?? null),
            more: $more,
        );
    }

    /**
     * @param  ArtifactScreen  $screen
     * @param  int  $tookMs
     * @return ScreenOutcome
     */
    private function notChecked(ArtifactScreen $screen, int $tookMs): ScreenOutcome
    {
        $this->log->warning("A still screen did not pass the check: {$screen->id}");

        return $this->failed($screen, ScreenFault::NotChecked->value, $tookMs);
    }

    /**
     * @param  ArtifactScreen  $screen
     * @param  string  $reason
     * @param  int  $tookMs
     * @return ScreenOutcome
     */
    private function failed(ArtifactScreen $screen, string $reason, int $tookMs): ScreenOutcome
    {
        return new ScreenOutcome($screen->id, $tookMs, reason: new Some($reason));
    }

    /**
     * The notes of the result, with only the reasons there are and names cut to their length.
     *
     * @param  mixed  $notes
     * @return list<array{reason: string, names: list<string>}>
     */
    private function leftOutOf(mixed $notes): array
    {
        $kept = new LeftOut();
        $entries = is_array($notes) ? $notes : [];

        foreach ($entries as $note) {
            $reason = is_array($note) && is_string($note['reason'] ?? null)
                ? LeftOutReason::tryFrom($note['reason'])
                : null;

            $names = is_array($note['names'] ?? null) ? array_filter($note['names'], is_string(...)) : [];

            if ($reason !== null) {
                $kept->add($reason, ...array_slice($names, 0, 2));
            }
        }

        return array_map(
            static fn ($note): array => [
                'reason' => $note->reason->value,
                'names' => $note->names,
            ],
            $kept->notes(),
        );
    }

    /**
     * Whether a file, and no link, stands at the path and is no larger than the limit.
     */
    private function isPlainFile(string $path, int $limit): bool
    {
        return $this->files->exists($path) && $this->files->type($path) === 'file' && $this->files->size($path) <= $limit;
    }
}
