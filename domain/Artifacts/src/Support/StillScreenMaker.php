<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Commands\DeferArtifactFileRemoval\DeferArtifactFileRemovalCommand;
use Domain\Artifacts\Dto\ScreenOutcome;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Enums\ScreenFault;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Still\LeftOut;
use Domain\Artifacts\Still\LeftOutNote;
use Domain\Artifacts\Still\LeftOutReason;
use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\Still\ScreenMode;
use Domain\Artifacts\System\SystemTokens;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * Writes screens of one version in a container that sees only their files, and keeps what passes the check.
 */
final readonly class StillScreenMaker
{
    private const int SCREEN_SECONDS = 10;

    private const int FILE_LIMIT = 5 * 1024 * 1024;

    private const int CIRCLE_ID_LIMIT = 5;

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
        private StillContainer $container,
        private Filesystem $files,
        private ArtifactDisk $disk,
        private ScreenBytesCheck $check,
        private LoggerInterface $log,
        private CommandBus $commands,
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
        $root = $this->container->root();
        $run = (string) Str::ulid();
        $folder = $root.'/'.$run;

        try {
            $this->prepare($folder, $versionId, $screens);

            if (! $this->container->runs($run, $screens)) {
                return $this->notMade($screens);
            }

            return array_map(
                fn (ArtifactScreen $screen, int $at): ScreenOutcome => $this->outcomeOf(
                    $screen->id,
                    $screen->name,
                    $folder,
                    $at + 1,
                ),
                $screens,
                array_keys($screens),
            );
        } finally {
            $this->files->deleteDirectory($folder);
        }
    }

    /**
     * The playing file a public copy holds; none when none could be written.
     *
     * @param  string  $versionId
     * @param  list<ArtifactScreen>  $screens
     * @return Option<string>
     */
    public function publicPlayingFile(string $versionId, array $screens): Option
    {
        $run = (string) Str::ulid();
        $folder = $this->container->root().'/'.$run;

        try {
            $this->prepare($folder, $versionId, $screens);

            $program = new EnvironmentVariableBag()->with('PROGRAM', 'play-public');
            $html = "{$folder}/out/1.html";

            if (! $this->container->runs($run, [$versionId], $program)
                || ! $this->container->isPlainFile($html, self::FILE_LIMIT)) {
                return new None();
            }

            $file = $this->files->get($html);

            return Option::when($this->check->passesPublicPlaying($file), $file);
        } finally {
            $this->files->deleteDirectory($folder);
        }
    }

    /**
     * The one playing file of those screens of the version; the folder of the run goes afterwards, always.
     *
     * @param  string  $versionId
     * @param  string  $playingId
     * @param  list<ArtifactScreen>  $screens
     * @return ScreenOutcome
     */
    public function playingFile(string $versionId, string $playingId, array $screens): ScreenOutcome
    {
        $root = $this->container->root();
        $run = (string) Str::ulid();
        $folder = $root.'/'.$run;

        try {
            $this->prepare($folder, $versionId, $screens);

            $program = new EnvironmentVariableBag()->with('PROGRAM', 'play');

            if (! $this->container->runs($run, [$playingId], $program)) {
                return new ScreenOutcome($playingId, 0, isRemembered: false, reason: new Some(ScreenFault::NotMade->value));
            }

            return $this->outcomeOf($playingId, 'play', $folder, 1, ScreenMode::Playing);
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
        $files = $version->files();

        $job = [
            'screens' => [],
            'styles' => [],
            'parts' => [],
            'fonts' => [],
            'quiet' => 0,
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

        $this->addSystem($folder, $version, $job);

        foreach ($screens as $screen) {
            $job['screens'][] = [
                'name' => $screen->name,
                'file' => $artifact->type->sourceOfScreen($screen->name),
                'width' => $screen->width,
                'height' => $screen->height,
                'flows' => $artifact->type->isAsWideAsItsReader(),
            ];
        }

        $this->files->put($folder.'/in/screens.json', json_encode($job, JSON_THROW_ON_ERROR));
    }

    /**
     * Puts the values, the stylesheet and the fonts of the design system the version is drawn with before its own, and
     * counts its stylesheets.
     *
     * @param  string  $folder
     * @param  ArtifactVersion  $version
     * @param  array  $job
     * @param  array{
     *     screens: list<mixed>,
     *     styles: list<string>,
     *     parts: array<string, string>,
     *     fonts: array<string, string>,
     *     quiet: int,
     * }  $job
     * @return void
     */
    private function addSystem(string $folder, ArtifactVersion $version, array &$job): void
    {
        $sheets = [];

        foreach ($version->systemFiles() as $name => $file) {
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
        $job['quiet'] = count($sheets);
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
     * What became of the screen, read from what the container wrote.
     *
     * @param  string  $id
     * @param  string  $name
     * @param  string  $folder
     * @param  int  $number
     * @param  ScreenMode  $mode
     * @return ScreenOutcome
     */
    private function outcomeOf(
        string $id,
        string $name,
        string $folder,
        int $number,
        ScreenMode $mode = ScreenMode::Still,
    ): ScreenOutcome {
        $written = "{$folder}/out/{$number}.json";

        if (! $this->container->isPlainFile($written, self::RESULT_LIMIT)) {
            return $this->failed($id, ScreenFault::Stopped->value, self::SCREEN_SECONDS * 1000);
        }

        $result = json_decode($this->files->get($written), true);
        $tookMs = $this->tookMilliseconds($result);

        if (is_array($result) && is_string($result['reason'] ?? null)) {
            return $this->failed($id, $this->reasonOf($result['reason']), $tookMs, $this->circleOf($result));
        }

        $html = "{$folder}/out/{$number}.html";

        if (! is_array($result) || ! $this->container->isPlainFile($html, self::FILE_LIMIT)) {
            return $this->notChecked($id, $tookMs);
        }

        return $this->keptOutcome(
            $id,
            $name,
            $html,
            $result,
            $tookMs,
            $mode,
        );
    }

    /**
     * The outcome of a written screen, kept when it is whole and passes the check.
     *
     * @param  string  $id
     * @param  string  $name
     * @param  string  $path
     * @param  array<mixed>  $result
     * @param  int  $tookMs
     * @param  ScreenMode  $mode
     * @return ScreenOutcome
     */
    private function keptOutcome(
        string $id,
        string $name,
        string $path,
        array $result,
        int $tookMs,
        ScreenMode $mode,
    ): ScreenOutcome {
        $content = $this->files->get($path);
        $held = $this->disk->holdText($content, self::FILE_LIMIT, $name);

        $isWhole = isset($result['length'], $result['digest'])
            && $result['length'] === $held->size
            && $result['digest'] === $held->digest;

        $passes = $mode === ScreenMode::Playing
            ? $this->check->passesPlaying($content)
            : $this->check->passes($content);

        if (! $isWhole || ! $passes) {
            $this->disk->discard($held);

            return $this->notChecked($id, $tookMs);
        }

        // Until the outcome is recorded nothing names these bytes, so a lost worker leaves their removal behind.
        $this->commands->dispatch(new DeferArtifactFileRemovalCommand($held->digest));

        $this->disk->keep($held);

        return new ScreenOutcome(
            $id,
            $tookMs,
            fileDigest: new Some($held->digest),
            fileSize: $held->size,
            leftOut: $this->leftOutOf($result['leftOut'] ?? null),
            more: $this->moreLeftOut($result),
        );
    }

    /**
     * The outcome of a screen that did not pass the check.
     *
     * @param  string  $id
     * @param  int  $tookMs
     * @return ScreenOutcome
     */
    private function notChecked(string $id, int $tookMs): ScreenOutcome
    {
        $this->log->warning("A still screen did not pass the check: {$id}");

        return $this->failed($id, ScreenFault::NotChecked->value, $tookMs);
    }

    /**
     * The outcome of a screen that was not made, with the reason.
     *
     * @param  string  $id
     * @param  string  $reason
     * @param  int  $tookMs
     * @param  list<LeftOutNote>  $notes
     * @return ScreenOutcome
     */
    private function failed(string $id, string $reason, int $tookMs, array $notes = []): ScreenOutcome
    {
        return new ScreenOutcome($id, $tookMs, leftOut: $notes, reason: new Some($reason));
    }

    /**
     * The reason the writer gave, when it is one it may give.
     */
    private function reasonOf(string $given): string
    {
        if ($given === ScreenFault::TookTooLong->value) {
            return $given;
        }

        return NotShownReason::tryFrom($given)->value ?? ScreenFault::NotChecked->value;
    }

    /**
     * A note of the first ids that lead back to each other, when the result names any.
     *
     * @param  array<string, mixed>  $result
     * @return list<LeftOutNote>
     */
    private function circleOf(array $result): array
    {
        if (! is_array($result['circle'] ?? null) || $result['circle'] === []) {
            return [];
        }

        $ids = array_slice(array_filter($result['circle'], is_string(...)), 0, self::CIRCLE_ID_LIMIT);
        $notes = new LeftOut();

        $notes->add(LeftOutReason::Circle, implode(', ', $ids));

        return $notes->notes();
    }

    /**
     * The notes of the result, with only the reasons there are and names cut to their length.
     *
     * @param  mixed  $notes
     * @return list<LeftOutNote>
     */
    private function leftOutOf(mixed $notes): array
    {
        $kept = new LeftOut();
        $entries = is_array($notes) ? $notes : [];

        foreach ($entries as $note) {
            if (! is_array($note) || ! is_string($note['reason'] ?? null)) {
                continue;
            }

            $reason = LeftOutReason::tryFrom($note['reason']);
            $names = $this->namesOf($note);

            if ($reason !== null) {
                $kept->add($reason, ...array_slice($names, 0, 2));
            }
        }

        return $kept->notes();
    }

    /**
     * How long the drawing took.
     */
    private function tookMilliseconds(mixed $result): int
    {
        if (! is_array($result) || ! is_int($result['tookMs'] ?? null)) {
            return 0;
        }

        return max(0, $result['tookMs']);
    }

    /**
     * How many more were left out.
     *
     * @param  array<string, mixed>  $result
     * @return int
     */
    private function moreLeftOut(array $result): int
    {
        if (! is_int($result['more'] ?? null)) {
            return 0;
        }

        return max(0, $result['more']);
    }

    /**
     * The names the note gives.
     *
     * @param  array<string, mixed>  $note
     * @return array<string>
     */
    private function namesOf(array $note): array
    {
        if (! is_array($note['names'] ?? null)) {
            return [];
        }

        return array_filter($note['names'], is_string(...));
    }
}
