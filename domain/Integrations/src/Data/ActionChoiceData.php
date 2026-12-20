<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which actions of a service were ticked: all of them or none, apart from the ones named. So a list of thousands is
 * chosen without sending it.
 */
#[TypeScript]
final class ActionChoiceData extends JournalData
{
    /**
     * @param  bool  $isAll
     * @param  list<string>  $except  the keys of the actions that are the other way
     */
    public function __construct(
        public readonly bool $isAll,
        public readonly array $except,
    ) {}

    /**
     * Whether the action with the key is ticked.
     */
    public function includes(string $key): bool
    {
        return $this->isAll !== in_array($key, $this->except, true);
    }
}
