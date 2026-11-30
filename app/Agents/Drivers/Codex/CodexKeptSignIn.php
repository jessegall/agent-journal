<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Codex;

use App\Agents\Drivers\Contracts\PlanPart;
use App\Values\DriverStart;
use App\Values\PlanAddition;

/**
 * The file of Codex's sign-in its owner's machine keeps for the project between two sessions on its own terminal: the
 * auth.json Codex reads and refreshes in its home.
 */
final readonly class CodexKeptSignIn implements PlanPart
{
    private const string CREDENTIAL = 'auth.json';

    public function __invoke(DriverStart $start): PlanAddition
    {
        return new PlanAddition(keptFiles: [CodexHome::FILES_FOLDER.'/'.self::CREDENTIAL]);
    }
}
