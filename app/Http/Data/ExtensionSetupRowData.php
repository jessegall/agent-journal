<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The row of an extension's page that leads through its setup again.
 */
#[TypeScript]
final class ExtensionSetupRowData extends JournalData
{
    public function __construct(
        public readonly string $heading,
        public readonly string $name,
        public readonly string $line,
        public readonly string $buttonLabel,
        public readonly string $href,
    ) {}
}
