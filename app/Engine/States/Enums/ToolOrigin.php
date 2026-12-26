<?php

declare(strict_types=1);

namespace App\Engine\States\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;

/**
 * Whose tools a rule is about: everybody's, those of the journal, or those of the driver itself.
 */
enum ToolOrigin: string
{
    use ComparesSelf;

    case Anywhere = 'anywhere';

    case Journal = 'journal';

    case Driver = 'driver';

    /**
     * Whether the tool of the call comes from there. A tool of the journal is known by its name, whatever it does.
     */
    public function includes(HookCall $call): bool
    {
        $isOfJournal = $call->toolName->filter(JournalTool::isNamed(...))->isDefined();

        return match ($this) {
            self::Anywhere => true,
            self::Journal => $isOfJournal,
            self::Driver => ! $isOfJournal,
        };
    }
}
