<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\Dto\StagedFile;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Dto\ReleaseFile;
use Domain\Toolkits\Dto\StepRecipe;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Reads the reviewed folder of a shipped install step: its Dockerfile, the files beside it and its lock of release
 * files.
 */
final readonly class StepRecipeReader
{
    /**
     * The lock files.
     */
    private const array LOCK_FILES = [
        'Dockerfile',
        'files.lock',
        'commands.lock',
    ];

    public function __construct(
        private Filesystem $files,
        private string $folder = __DIR__.'/../../resources/steps',
    ) {}

    /**
     * The recipe of the step's reviewed folder, or for a step of a release archive the one that copies its programs.
     */
    public function recipeOf(FrozenEntryData $step): StepRecipe
    {
        if ($step->isFromArchive()) {
            return StepRecipe::ofArchive($step);
        }

        $stepFolder = "{$this->folder}/{$step->reference->key}/{$step->recipeDigest()}";
        $stepFiles = $this->files->allFiles($stepFolder);
        $reviewed = array_values(array_filter($stepFiles, self::isReviewedFile(...)));

        return StepRecipe::from([
            'dockerfile' => $this->files->get("{$stepFolder}/Dockerfile"),
            'reviewedFiles' => array_map($this->stagedFileOf(...), $reviewed),
            'releaseFiles' => $this->releaseFilesOf($stepFolder),
        ]);
    }

    /**
     * Whether the file is one of the step's own files the recipe copies, not its Dockerfile or a lock.
     */
    private static function isReviewedFile(SplFileInfo $file): bool
    {
        return ! in_array($file->getRelativePathname(), self::LOCK_FILES, true);
    }

    /**
     * A reviewed file as the build folder stages it, with its digest and its mode.
     */
    private function stagedFileOf(SplFileInfo $file): StagedFile
    {
        $mode = ($file->getPerms() & 0111) === 0 ? '0644' : '0755';

        return StagedFile::from([
            'source' => $file->getPathname(),
            'destination' => $file->getRelativePathname(),
            'mode' => $mode,
            'digest' => $this->files->hash($file->getPathname(), 'sha256'),
        ]);
    }

    /**
     * The release files the step's lock names, one line per file with its fields split by tabs and comments left out;
     * none for a step without a lock.
     *
     * @param  string  $stepFolder
     * @return list<ReleaseFile>
     */
    private function releaseFilesOf(string $stepFolder): array
    {
        $lockPath = "{$stepFolder}/files.lock";

        if (! $this->files->exists($lockPath)) {
            return [];
        }

        $files = [];

        foreach ($this->files->lines($lockPath) as $line) {
            if (Option::fromValue($line)->isEmpty() || str_starts_with($line, '#')) {
                continue;
            }

            [$platform, $url, $sha256, $member, $memberSha256, $target] = explode("\t", $line);

            $files[] = ReleaseFile::from([
                'platform' => $platform,
                'url' => $url,
                'sha256' => $sha256,
                'member' => new Some($member)->filter(self::isGiven(...)),
                'memberSha256' => new Some($memberSha256)->filter(self::isGiven(...)),
                'target' => $target,
            ]);
        }

        return $files;
    }

    /**
     * Whether a field of the lock holds a value, not the dash of an empty one.
     */
    private static function isGiven(string $field): bool
    {
        return $field !== '-';
    }
}
