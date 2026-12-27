<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last known connection state of a machine.
 */
#[TypeScript]
enum MachineStatus: string
{
    use ComparesSelf;

    case Online = 'online';
    case Offline = 'offline';
    case Duplicate = 'duplicate';

    /**
     * The connection state as it appears in the machine list.
     */
    public function label(): string
    {
        return match ($this) {
            self::Online => __('terminals.machines.online'),
            self::Offline => __('terminals.machines.offline'),
            self::Duplicate => __('terminals.machines.duplicate'),
        };
    }
}
