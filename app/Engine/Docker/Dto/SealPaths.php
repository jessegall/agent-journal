<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalData;

/**
 * What of an image decides whether the journal's files in it work: the paths laid over it again, the paths that have to
 * stay as they are, and the folders whose rights and owner have to stay.
 */
final class SealPaths extends JournalData
{
    /**
     * The way of reading of a seal that names none.
     */
    private const string FIRST_READING = '2';

    /**
     * @param  list<string>  $restored  files, and folders ending in a slash, copied back from the provider image
     * @param  list<string>  $watched  compared with all they hold, also to stay absent
     * @param  list<string>  $folders  compared without what they hold
     * @param  string  $reading  the way a digest of the paths was read
     */
    public function __construct(
        public readonly array $restored,
        public readonly array $watched,
        public readonly array $folders,
        public readonly string $reading = self::FIRST_READING,
    ) {}

    /**
     * The same paths, read the way given.
     */
    public function readAs(string $reading): self
    {
        return clone ($this, ['reading' => $reading]);
    }

    /**
     * The same paths with only these of them copied back, and the others watched in their place.
     *
     * @param  list<string>  $held
     * @return self
     */
    public function restoringOnly(array $held): self
    {
        $absent = array_values(array_diff($this->restored, $held));

        return clone ($this, [
            'restored' => array_values(array_intersect($this->restored, $held)),
            'watched' => [...$this->watched, ...$absent],
        ]);
    }

    /**
     * The same paths with more of them copied back.
     */
    public function restoring(string ...$paths): self
    {
        return clone ($this, ['restored' => [...$this->restored, ...array_values($paths)]]);
    }
}
