<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The line that connects a machine: the command to paste, or what keeps it from being given now.
 */
#[TypeScript]
final class ConnectLineData extends JournalData
{
    /**
     * @param  Option<string>  $command
     * @param  Option<string>  $notice
     */
    public function __construct(public readonly Option $command, public readonly Option $notice) {}
}
