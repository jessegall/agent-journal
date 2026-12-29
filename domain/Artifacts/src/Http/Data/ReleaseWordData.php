<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Words of a file and where they stand: in the text, in an attribute or in a style.
 */
#[TypeScript]
final class ReleaseWordData extends JournalData
{
    public function __construct(public readonly string $where, public readonly string $words) {}
}
