<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The text of a script as its editor opens it.
 */
#[TypeScript]
final class ScriptTextData extends JournalData
{
    public function __construct(public readonly string $id, public readonly string $source) {}
}
