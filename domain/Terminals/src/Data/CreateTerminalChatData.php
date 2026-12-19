<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What a new terminal chat is made with: the start code the launcher sends with each start.
 */
final class CreateTerminalChatData extends CommandData
{
    /**
     * @param  string  $startCode
     * @param  array<string, string>  $tabChoices
     * @param  bool  $skipsPermissions  whether the program starts without asking permission for each tool
     * @param  bool  $canType  whether the chat's terminal can type a waiting message into its program
     */
    public function __construct(
        #[Max(64), Regex('/^[0-9a-z]+$/')]
        public readonly string $startCode,
        #[ChildValue]
        public readonly array $tabChoices = [],
        public readonly bool $skipsPermissions = false,
        public readonly bool $canType = true,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $startCode
     * @param  array<string, string>  $tabChoices
     * @param  bool  $skipsPermissions
     * @param  bool  $canType
     * @return static
     */
    public static function new(
        string $startCode,
        array $tabChoices = [],
        bool $skipsPermissions = false,
        bool $canType = true,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
