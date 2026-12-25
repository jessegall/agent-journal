<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a detail of a text shows: a fact to read, a line to write, one choice out of a few, a switch, or a button with actions of its
 * own.
 */
#[TypeScript]
enum EditorDetailType: string
{
    use ComparesSelf;

    case Heading = 'heading';
    case Fact = 'fact';
    case Text = 'text';
    case Choice = 'choice';
    case Switch = 'switch';
    case Pill = 'pill';
}
