<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Toolkits\Catalogue\ToolkitDigest;
use Domain\Toolkits\Contracts\EntryDefinition;
use Domain\Toolkits\Dto\EntryCopy;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Dto\ReleaseFile;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\StepSource;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * An install step that puts files into an image: the steps it needs first, the platforms it runs on, the one source it
 * comes from, the digest of its reviewed recipe and the locked inputs it takes.
 */
final class InstallStepData extends JournalData implements EntryDefinition
{
    private const string PROGRAMS_FOLDER = '/opt/programs';

    /**
     * The platforms a step of Dockerfile lines runs on.
     */
    private const array LINES_PLATFORMS = ['linux/amd64', 'linux/arm64'];

    /**
     * @param  list<EntryReferenceData>  $requires
     * @param  list<string>  $platforms  such as linux/amd64
     * @param  StepSource  $source
     * @param  string  $recipeDigest
     * @param  array<string, mixed>  $inputs
     */
    public function __construct(
        #[Present]
        #[DataCollectionOf(EntryReferenceData::class)]
        public readonly array $requires,
        public readonly array $platforms,
        public readonly StepSource $source,
        public readonly string $recipeDigest,
        #[Present]
        #[RawData('each source of a step has inputs of its own, stored as sent')]
        public readonly array $inputs,
    ) {}

    /**
     * The step that puts the programs of a checked archive into the folder of its key.
     *
     * @param  string  $key
     * @param  string  $url
     * @param  string  $sha256
     * @param  string  $platform
     * @param  list<ArchiveFileData>  $programs
     * @return self
     *
     * @throws ArchiveRefused
     */
    public static function ofArchive(string $key, string $url, string $sha256, string $platform, array $programs): self
    {
        $files = [];
        $exports = [];

        foreach ($programs as $program) {
            $exports[$program->command] = self::PROGRAMS_FOLDER."/{$key}/bin/{$program->command}";

            $files[] = [
                'member' => $program->member,
                'sha256' => $program->sha256->getOrThrow(ArchiveRefused::notChecked()),
                'command' => $program->command,
            ];
        }

        $inputs = [
            'url' => $url,
            'sha256' => $sha256,
            'files' => $files,
            'exports' => $exports,
        ];

        return self::from([
            'platforms' => [$platform],
            'source' => StepSource::Archive,
            'recipeDigest' => ToolkitDigest::of($inputs),
            'inputs' => $inputs,
        ]);
    }

    /**
     * The step that runs the Dockerfile lines in the agent image, offering each command where the PATH leads to it.
     *
     * @param  string  $lines
     * @param  list<string>  $commands
     * @return self
     */
    public static function ofLines(string $lines, array $commands): self
    {

        $inputs = [
            'lines' => $lines,
            'exports' => array_combine($commands, $commands),
        ];

        return self::from([
            'platforms' => self::LINES_PLATFORMS,
            'source' => StepSource::Lines,
            'recipeDigest' => ToolkitDigest::of($inputs),
            'inputs' => $inputs,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function links(): array
    {
        return array_map(EntryLink::step(...), $this->requires);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entryType(): EntryType
    {
        return EntryType::Step;
    }

    /**
     * The step with every file it puts under the folder of one key moved to the folder of another; refused for a step
     * that was not checked from an archive, whose files cannot move.
     *
     * @param  string  $fromKey
     * @param  string  $toKey
     * @return self
     *
     * @throws ToolkitRefused
     */
    public function relocated(string $fromKey, string $toKey): self
    {
        if ($this->source->isNot(StepSource::Archive)) {
            throw ToolkitRefused::notRelocatable();
        }

        $fromFolder = self::PROGRAMS_FOLDER."/{$fromKey}/";
        $toFolder = self::PROGRAMS_FOLDER."/{$toKey}/";

        return self::from([
            ...$this->toArray(),
            'inputs' => $this->inputsMoved($fromFolder, $toFolder),
        ]);
    }

    /**
     * The inputs with each path below the one folder below the other.
     *
     * @param  string  $fromFolder
     * @param  string  $toFolder
     * @return array<string, mixed>
     */
    private function inputsMoved(string $fromFolder, string $toFolder): array
    {
        $inputs = $this->inputs;

        array_walk_recursive($inputs, static function (mixed &$value) use ($fromFolder, $toFolder): void {
            if (is_string($value)) {
                $value = Str::replaceStart($fromFolder, $toFolder, $value);
            }
        });

        return $inputs;
    }

    /**
     * {@inheritDoc}
     *
     * An install step's copy moves its files to the folder of its new key.
     */
    #[Override]
    public function copied(string $fromKey, EntryCopy $copy): self
    {
        return $this->relocated($fromKey, $copy->key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function availablePrograms(): array
    {
        return [];
    }

    /**
     * The program names the step offers, each with its absolute path in an image.
     *
     * @return array<string, string>
     */
    public function exports(): array
    {
        return $this->inputs['exports'] ?? [];
    }

    /**
     * The Dockerfile lines of a step that runs them.
     */
    public function lines(): string
    {
        return (string) $this->inputs['lines'];
    }

    /**
     * Whether the step's digest is that of its inputs.
     */
    public function namesDigestOfInputs(): bool
    {
        return ToolkitDigest::of($this->inputs) === $this->recipeDigest;
    }

    /**
     * The release files a step from an archive takes, one for each program it copies out of it.
     *
     * @return list<ReleaseFile>
     */
    public function archiveFiles(): array
    {
        $files = [];

        foreach ($this->inputs['files'] as $file) {
            $member = Option::fromValue($file['member']);
            $memberSha256 = Option::fromValue($file['sha256']);

            $files[] = new ReleaseFile(
                platform: $this->platforms[0],
                url: $this->inputs['url'],
                sha256: $this->inputs['sha256'],
                target: "programs/{$file['command']}",
                isFromUser: true,
                member: $member,
                memberSha256: $memberSha256,
            );
        }

        return $files;
    }
}
