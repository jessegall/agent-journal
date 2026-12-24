<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What came of a call of an action: the service did it, turned it down or never answered, or the owner of the
 * integration did not allow it.
 */
#[TypeScript]
enum CallOutcome: string
{
    use ComparesSelf;

    case Done = 'done';
    case Refused = 'refused';
    case Denied = 'denied';
    case NoAnswer = 'no_answer';

    /**
     * The outcome as a user reads it.
     */
    public function label(): string
    {
        return __("integrations.call_outcome.{$this->value}");
    }
}
