<?php

declare(strict_types=1);

namespace Domain\Terminals\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Terminals\Enums\AccountChangeWait;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A chat started in a linked folder, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class TerminalChatResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $ownerId
     * @param  string  $agentActorId
     * @param  string  $inboxId
     * @param  string  $projectId
     * @param  string  $driverRunId
     * @param  Option<string>  $parentActorId
     * @param  string  $startCode
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isConnected
     * @param  Carbon  $connectedUntil
     * @param  int  $version
     * @param  Option<string>  $continueCode
     * @param  Option<string>  $continueSecretDigest
     * @param  Option<string>  $continueMachine
     * @param  Option<string>  $continueUntil
     * @param  bool  $isContinueAllowed
     * @param  bool  $skipsPermissions
     * @param  bool  $canType
     * @param  Option<string>  $copyBranch
     * @param  bool  $isInCopy
     * @param  bool  $hasTerminalWindow
     * @param  int  $copiesRemade
     * @param  bool  $worksWithoutTerminal
     * @param  bool  $runsWithoutTerminal
     * @param  bool  $hasOwnFlags
     * @param  Option<AccountChangeWait>  $accountChangeWait
     * @param  bool  $awaitsFirstStart
     * @param  Option<string>  $linkedFolder
     * @param  bool  $isStartedByProgram
     * @param  Option<string>  $machineStart
     */
    public function __construct(
        public readonly string $id,
        public readonly string $ownerId,
        public readonly string $agentActorId,
        public readonly string $inboxId,
        public readonly string $projectId,
        public readonly string $driverRunId,
        public readonly Option $parentActorId,
        public readonly string $startCode,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isConnected,
        public readonly Carbon $connectedUntil,
        public readonly int $version,
        public readonly Option $continueCode,
        public readonly Option $continueSecretDigest,
        public readonly Option $continueMachine,
        public readonly Option $continueUntil,
        public readonly bool $isContinueAllowed,
        public readonly bool $skipsPermissions,
        public readonly bool $canType,
        public readonly Option $copyBranch,
        public readonly bool $isInCopy,
        public readonly bool $hasTerminalWindow,
        public readonly int $copiesRemade,
        public readonly bool $worksWithoutTerminal,
        public readonly bool $runsWithoutTerminal,
        public readonly bool $hasOwnFlags,
        public readonly Option $accountChangeWait,
        public readonly bool $awaitsFirstStart,
        public readonly Option $linkedFolder,
        public readonly bool $isStartedByProgram,
        public readonly Option $machineStart,
    ) {}
}
