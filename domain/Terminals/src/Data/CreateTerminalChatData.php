<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\ChildValue;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What a new terminal chat is made with: the start code the launcher sends with each start.
 */
final class CreateTerminalChatData extends JournalData
{
    /**
     * @param  string  $startCode
     * @param  array<string, string>  $tabChoices
     * @param  bool  $skipsPermissions  whether the program starts without asking permission for each tool
     */
    public function __construct(
        #[Max(64), Regex('/^[0-9a-z]+$/')]
        public readonly string $startCode,
        #[ChildValue]
        public readonly array $tabChoices = [],
        public readonly bool $skipsPermissions = false,
    ) {}
}
