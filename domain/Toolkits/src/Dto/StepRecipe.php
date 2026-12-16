<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Drivers\Dto\StagedFile;
use App\Engine\Data\JournalDto;
use Domain\Toolkits\Data\FrozenEntryData;
use PhpOption\Some;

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
     * The recipe of a step whose programs come out of a release archive: each is taken from it and copied into the folder of
     * the step.
     */
    public static function ofArchive(FrozenEntryData $step): self
    {
        $value = $step->definition->value;
        $inputs = $value['inputs'];
        $files = [];

        foreach ($inputs['files'] as $file) {
            $files[] = ReleaseFile::from([
                'platform' => $value['platforms'][0],
                'url' => $inputs['url'],
                'sha256' => $inputs['sha256'],
                'member' => new Some($file['member']),
                'memberSha256' => $file['sha256'],
                'target' => "programs/{$file['command']}",
                'isFromPerson' => true,
            ]);
        }

        return self::from([
            'dockerfile' => "FROM scratch\nCOPY programs/ /opt/programs/{$step->reference->key}/bin/\n",
            'reviewedFiles' => [],
            'releaseFiles' => $files,
        ]);
    }

    /**
     * The release files the step takes on the platform.
     *
     * @param  string  $platform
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
