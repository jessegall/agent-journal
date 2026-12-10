<?php

declare(strict_types=1);

namespace Domain\Scripts\Support\Keywords;

use Domain\Scripts\Contracts\ScriptTrigger as ScriptTriggerContract;
use Domain\Scripts\Data\TriggerPolicy;

/**
 * @deprecated
 */
final readonly class ScriptTrigger implements ScriptTriggerContract
{
    public function policy(): TriggerPolicy
    {
        return new TriggerPolicy('final-checks', 'return-policy', 'return-policy');
    }
}
