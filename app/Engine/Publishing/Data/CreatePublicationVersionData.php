<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Data;

use App\Engine\Data\CommandData;
use App\Engine\Publishing\Contracts\AgentFile;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The files a new version of an agent's files holds.
 */
final class CreatePublicationVersionData extends CommandData
{
    /**
     * @param  list<PublishedFileData>  $files
     */
    public function __construct(
        #[Present]
        #[DataCollectionOf(PublishedFileData::class)]
        public readonly array $files,
    ) {}

    /**
     * The version that holds these files, checked by its rules.
     *
     * @param  list<AgentFile>  $files
     * @return static
     */
    public static function new(array $files): static
    {
        return self::validateAndCreate(['files' => PublishedFileData::collect($files)]);
    }

    /**
     * The digest of the whole list, the same for the same files in any order.
     */
    public function digest(): string
    {
        $lines = array_map(
            static fn (PublishedFileData $file): string => "{$file->destination} {$file->digest}",
            $this->files,
        );

        sort($lines);

        return hash('sha256', implode("\n", $lines));
    }
}
