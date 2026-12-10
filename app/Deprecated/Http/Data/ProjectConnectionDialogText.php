<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The words of the Add project dialog around its ways in: its titles, states, notes and buttons. A remote hint names
 * the machine where it reads :machine.
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectConnectionDialogText extends Data
{
    public function __construct(
        public readonly string $connectedTitle,
        public readonly string $connectedLine,
        public readonly string $connectedMark,
        public readonly string $clonedLine,
        public readonly string $addingTitle,
        public readonly string $repositoryWord,
        public readonly string $chooseRepositoryTitle,
        public readonly string $commandRefused,
        public readonly string $cloneStarting,
        public readonly string $reportedFolder,
        public readonly string $confirmRemoteHint,
        public readonly string $confirmHint,
        public readonly string $endedTitle,
        public readonly string $endedLine,
        public readonly string $commandMaking,
        public readonly string $waysLine,
        public readonly string $listedLabel,
        public readonly string $connectAnother,
        public readonly string $openProject,
        public readonly string $chooseAnotherRepository,
        public readonly string $tryAgain,
        public readonly string $stopClone,
        public readonly string $close,
        public readonly string $chooseAgain,
        public readonly string $confirmFolder,
        public readonly string $newCommand,
        public readonly string $cancel,
        public readonly string $back,
    ) {}
}
