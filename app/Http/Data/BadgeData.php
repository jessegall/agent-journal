<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A word that marks a record in a list and in its reader, such as Local, with what it means on hover.
 */
#[TypeScript]
final class BadgeData extends JournalData
{
    public function __construct(public readonly string $label, public readonly string $hint) {}
}
