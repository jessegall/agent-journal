<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The forms a word or phrase of a trigger counts in.
 */
#[TypeScript]
final class TriggerPluralData extends JournalData
{
    /**
     * @param  string  $word
     * @param  list<string>  $forms
     */
    public function __construct(public readonly string $word, public readonly array $forms) {}
}
