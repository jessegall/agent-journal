<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Projects\Data\StorageContentsData;

/**
 * What one inspection of a storage found; no contents when the storage could not be read.
 */
final class ContentsRecord extends JournalDto
{
    /**
     * @param  Option<StorageContentsData>  $contents
     * @param  list<string>  $changed  the paths changed since the last commit
     * @param  int  $at  when it was found, as a timestamp
     */
    public function __construct(
        public readonly Option $contents,
        public readonly array $changed,
        public readonly int $at,
    ) {}

    /**
     * The record of contents that were just read, without the changed paths.
     */
    public static function of(StorageContentsData $contents): self
    {
        return new self(new Some($contents), [], CarbonImmutable::now()->getTimestamp());
    }

    /**
     * The record as the cache keeps it.
     *
     * @param  array{contents: array<string, mixed>, changed: list<string>, at: int}  $kept
     * @return self
     */
    public static function fromKept(array $kept): self
    {
        $contents = Option::when($kept['contents'] !== [], static fn () => StorageContentsData::from($kept['contents']));

        return new self($contents, $kept['changed'], $kept['at']);
    }
}
