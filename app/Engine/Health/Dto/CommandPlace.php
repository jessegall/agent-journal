<?php

declare(strict_types=1);

namespace App\Engine\Health\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Enums\DriverRunType;

/**
 * Where a command runs: on a connected machine, on the journal's own, or on a machine of the user nothing names.
 */
final class CommandPlace extends JournalDto
{
    private const string JOURNAL = 'journal';

    private const string UNKNOWN = 'unknown';

    /**
     * @param  Option<string>  $machineId
     * @param  bool  $isOnJournal
     */
    public function __construct(
        public readonly Option $machineId = new None(),
        public readonly bool $isOnJournal = false,
    ) {}

    /**
     * The place of the commands of a run of this type on this host.
     *
     * @param  Option<string>  $executionHost
     * @param  DriverRunType  $type
     * @return self
     */
    public static function ofRun(Option $executionHost, DriverRunType $type): self
    {
        return new self($executionHost, $executionHost->isEmpty() && $type->is(DriverRunType::Turn));
    }

    /**
     * The place a stored word stands for.
     */
    public static function ofWord(string $word): self
    {
        return match ($word) {
            self::JOURNAL => new self(isOnJournal: true),
            self::UNKNOWN => new self(),
            default => new self(new Some($word)),
        };
    }

    /**
     * The word the place is stored as.
     */
    public function word(): string
    {
        $elsewhere = $this->isOnJournal ? self::JOURNAL : self::UNKNOWN;

        return $this->machineId->getOrElse($elsewhere);
    }
}
