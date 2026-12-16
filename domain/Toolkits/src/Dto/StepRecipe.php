<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Drivers\Dto\StagedFile;
use App\Engine\Data\JournalDto;

/**
 * The reviewed recipe of an install step: its Dockerfile, the files its folder holds beside it, and the release files
 * it takes per platform.
 */
final class StepRecipe extends JournalDto
{
    /**
     * @param  string  $dockerfile
     * @param  list<StagedFile>  $reviewedFiles
     * @param  list<ReleaseFile>  $releaseFiles
     */
    public function __construct(
        public readonly string $dockerfile,
        public readonly array $reviewedFiles,
        public readonly array $releaseFiles,
    ) {}

    /**
     * The release files the step takes on the platform.
     *
     * @return list<ReleaseFile>
     */
    public function releaseFilesFor(string $platform): array
    {
        $taken = array_filter(
            $this->releaseFiles,
            static fn (ReleaseFile $file): bool => $file->platform === $platform,
        );

        return array_values($taken);
    }
}
