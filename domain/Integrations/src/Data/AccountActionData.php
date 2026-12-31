<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One choice of what to read a skill before.
 */
#[TypeScript]
final class AccountActionData extends JournalData
{
    /**
     * @param  string  $label
     * @param  Option<string>  $action  the key of one action; none for every action
     */
    public function __construct(public readonly string $label, public readonly Option $action) {}
}
