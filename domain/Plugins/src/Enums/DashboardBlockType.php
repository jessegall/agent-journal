<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a block of a plugin's dashboard shows. One of a type this journal does not know is kept as Unsupported.
 */
#[TypeScript]
enum DashboardBlockType: string
{
    use ComparesSelf;

    case SideBySide = 'row';
    case Card = 'card';
    case Heading = 'heading';
    case Text = 'text';
    case Number = 'number';
    case Bars = 'bars';
    case Progress = 'progress';
    case Table = 'table';
    case List = 'list';
    case Facts = 'facts';
    case Code = 'code';
    case File = 'file';
    case Trend = 'trend';
    case Button = 'button';
    case Unsupported = 'unsupported';
}
