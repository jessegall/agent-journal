<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One text a version sends every agent.
 */
#[TypeScript]
final class ExtensionTextData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $text
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $text,
    ) {}
}
