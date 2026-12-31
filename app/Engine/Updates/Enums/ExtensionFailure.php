<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a run for an extension failed, as the host updater writes it.
 */
enum ExtensionFailure: string
{
    use ComparesSelf;
    case Refused = 'refused';
    case Files = 'files';
    case Build = 'build';
    case Check = 'check';
    case Try = 'try';
    case Backup = 'backup';
    case Copy = 'copy';
    case Tables = 'tables';
    case Page = 'page';
    case Load = 'load';
    case Start = 'start';
    case Stopped = 'stopped';
    case Interrupted = 'interrupted';
    case Space = 'space';
    case Memory = 'memory';
    case Unsupported = 'unsupported';
    case Delete = 'delete';
    case Unnoted = 'unnoted';
    case Release = 'release';

    /**
     * The failure as the screen says it.
     */
    public function words(): string
    {
        return __("core.engine.extensions.failed.{$this->value}");
    }
}
