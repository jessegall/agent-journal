<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Options\Option;
use App\Engine\Options\None;
use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One choice of a value: the words a user reads and the values it saves.
 */
#[TypeScript]
final class TriggerChoiceData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<string>  $values  what is saved; one for a single value, none for the default
     * @param  Option<string>  $within  the value of the field it depends on under which it is offered; none for any
     */
    public function __construct(
        public readonly string $label,
        public readonly array $values,
        public readonly Option $within = new None(),
    ) {}
}
