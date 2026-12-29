<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\ExtensionStepState;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One step of an install as the screen draws it.
 */
#[TypeScript]
final class ExtensionStepData extends JournalData
{
    /**
     * @param  string  $name
     * @param  ExtensionStepState  $state
     * @param  Option<string>  $note
     * @param  Option<string>  $took
     */
    public function __construct(
        public readonly string $name,
        public readonly ExtensionStepState $state,
        public readonly Option $note = new None(),
        public readonly Option $took = new None(),
    ) {}
}
