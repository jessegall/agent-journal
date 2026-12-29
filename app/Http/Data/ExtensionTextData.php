<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One text a version sends every agent.
 */
#[TypeScript]
final class ExtensionTextData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $text,
    ) {}
}
