<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a new terminal chat is made with: the start code the launcher sends with each start.
 */
final class CreateTerminalChatData extends CommandData
{
    /**
     * @param  string  $startCode
     * @param  array<string, string>  $tabChoices
     * @param  bool  $skipsPermissions  whether the driver starts without asking permission for each tool
     * @param  bool  $canType  whether the chat's terminal can type a waiting message into its driver
     * @param  string|null  $parentActorId  the agent whose child agent runs in it, without a window
     * @param  string|null  $copyBranch  the branch of the child agent's own copy of the project; none works in its parent's folder
     * @param  bool  $isInCopy  whether the agent works in a copy of the linked folder
     * @param  bool  $hasTerminalWindow  whether the chat has a terminal its user can operate
     * @param  bool  $endsWithReport  whether nobody comes back to the work once it is reported
     */
    public function __construct(
        #[Max(64), Regex('/^[0-9a-z]+$/')]
        public readonly string $startCode,
        #[ChildValue]
        public readonly array $tabChoices = [],
        public readonly bool $skipsPermissions = false,
        public readonly bool $canType = true,
        #[Ulid]
        public readonly string|null $parentActorId = null,
        #[Max(100)]
        public readonly string|null $copyBranch = null,
        public readonly bool $isInCopy = false,
        public readonly bool $hasTerminalWindow = true,
        public readonly bool $endsWithReport = false,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $startCode
     * @param  array<string, string>  $tabChoices
     * @param  bool  $skipsPermissions
     * @param  bool  $canType
     * @param  string|null  $parentActorId
     * @param  string|null  $copyBranch
     * @param  bool  $isInCopy
     * @param  bool  $hasTerminalWindow
     * @param  bool  $endsWithReport
     * @return static
     */
    public static function new(
        string $startCode,
        array $tabChoices = [],
        bool $skipsPermissions = false,
        bool $canType = true,
        string|null $parentActorId = null,
        string|null $copyBranch = null,
        bool $isInCopy = false,
        bool $hasTerminalWindow = true,
        bool $endsWithReport = false,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
