<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ExternalId;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * One image as Docker lists it among all of them: its names, when it was made and the room it takes.
 */
final class ImageListing extends JournalDto
{
    /**
     * How Docker writes the name of an image that has none.
     */
    private const string NO_NAME = '<none>';

    /**
     * How the name of each image the journal builds begins.
     */
    private const string JOURNAL_NAME = 'journal-';

    /**
     * @param  string  $id
     * @param  int  $created
     * @param  int  $size
     * @param  int  $sharedSize  the bytes of layers another image holds too; -1 where Docker did not work it out
     * @param  Option<list<string>>  $repoTags
     * @param  Option<list<string>>  $repoDigests  the names with a digest of an image that was fetched
     */
    public function __construct(
        #[MapInputName('Id')]
        #[ExternalId('Docker')]
        public readonly string $id,
        #[MapInputName('Created')]
        public readonly int $created,
        #[MapInputName('Size')]
        public readonly int $size,
        #[MapInputName('SharedSize')]
        public readonly int $sharedSize,
        #[MapInputName('RepoTags')]
        public readonly Option $repoTags = new None(),
        #[MapInputName('RepoDigests')]
        public readonly Option $repoDigests = new None(),
    ) {}

    /**
     * The tags and digest names it is held under; none for an image without a name.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $names = [...$this->repoTags->getOrElse([]), ...$this->repoDigests->getOrElse([])];

        return new Collection($names)->reject(str_starts_with(?, self::NO_NAME))->values()->all();
    }

    /**
     * Whether the journal built it.
     */
    public function isOfJournal(): bool
    {
        return array_any($this->names(), str_starts_with(?, self::JOURNAL_NAME));
    }

    /**
     * Whether one of the names ends in one of the digests.
     *
     * @param  list<string>  $digests
     * @return bool
     */
    public function hasDigestIn(array $digests): bool
    {
        return array_any(
            $this->names(),
            static fn (string $name): bool => str_contains($name, '@')
                && in_array(substr($name, strpos($name, '@') + 1), $digests, true),
        );
    }

    /**
     * The bytes that removing it gives back: those no other image holds, none where that is not known.
     */
    public function ownBytes(): int
    {
        if ($this->sharedSize < 0) {
            return 0;
        }

        return max(0, $this->size - $this->sharedSize);
    }
}
