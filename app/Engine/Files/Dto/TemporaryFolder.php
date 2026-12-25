<?php

declare(strict_types=1);

namespace App\Engine\Files\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The folders one class makes for a while: the folder they stand in, how their names start and how long each is kept.
 */
final class TemporaryFolder extends JournalDto
{
    /**
     * How long, in seconds, one is kept when its class names no other time.
     */
    private const int KEPT_SECONDS_LIMIT = 3_600;

    /**
     * @param  string  $parent  the path of the folder they stand in
     * @param  Option<string>  $namePrefix  how their names start; none for every folder in it
     * @param  int  $keptSeconds  how long one stays after its last use, longer than the work in it takes
     * @param  Option<string>  $writtenFile  the file in it written at every use, whose time is that of the last use
     */
    private function __construct(
        public readonly string $parent,
        public readonly Option $namePrefix,
        public readonly int $keptSeconds,
        public readonly Option $writtenFile,
    ) {}

    /**
     * Every folder in the parent, each kept for an hour after it was made.
     */
    public static function in(string $parent): self
    {
        return new self($parent, new None(), self::KEPT_SECONDS_LIMIT, new None());
    }

    /**
     * Only those whose name starts with the prefix.
     */
    public function startingWith(string $prefix): self
    {
        return new self($this->parent, new Some($prefix), $this->keptSeconds, $this->writtenFile);
    }

    /**
     * Each kept for the seconds.
     */
    public function keptFor(int $seconds): self
    {
        return new self($this->parent, $this->namePrefix, $seconds, $this->writtenFile);
    }

    /**
     * Each kept from the last time the file in it was written, for one that is used more than once.
     */
    public function sinceWritten(string $file): self
    {
        return new self($this->parent, $this->namePrefix, $this->keptSeconds, new Some($file));
    }

    /**
     * Whether the folder with the name is one of them.
     */
    public function covers(string $name): bool
    {
        return $this->namePrefix->map(str_starts_with($name, ?))->getOrElse(true);
    }
}
