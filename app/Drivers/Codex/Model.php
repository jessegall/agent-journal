<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Drivers\Concerns\KeyedByValue;
use App\Engine\Drivers\Contracts\DriverModel;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

/**
 * The models Codex runs, by their full names, as Codex has no name that picks the newest version; the default first.
 */
#[Hidden]
enum Model: string implements DriverModel
{
    use ComparesSelf;
    use KeyedByValue;

    case Sol = 'gpt-6.2-sol';
    case Luna = 'gpt-6-luna';
    case Terra = 'gpt-6.1-terra';
    case Astra = 'gpt-6.2-astra';
}
