<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The kinds of setting a plugin may declare, each drawn by a field of the journal: a switch, a short text, a whole
 * number, one of fixed choices, or a list of file patterns inside the project.
 */
#[TypeScript]
enum PluginSettingType: string
{
    use ComparesSelf;

    case Flag = 'flag';
    case Text = 'text';
    case Number = 'number';
    case Choice = 'choice';
    case Paths = 'paths';
}
