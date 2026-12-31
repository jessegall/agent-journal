<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The texts of the program that the script of a line asks with and looks for in what the program says.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProgramTextsData extends JournalData
{
    public function __construct(
        public readonly string $askAttended,
        public readonly string $askByItself,
        public readonly string $askLogin,
        public readonly string $otherJournal,
        public readonly string $invalid,
        public readonly string $compare,
        public readonly string $press,
        public readonly string $connected,
        public readonly string $keepOpen,
        public readonly string $started,
        public readonly string $lineExpired,
        public readonly string $unreachable,
        public readonly string $clockWrong,
        public readonly string $dockerMissing,
        public readonly string $dockerOff,
    ) {}
}
