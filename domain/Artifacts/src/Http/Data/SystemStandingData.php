<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a person stands with the rules of a design system, and the yes they wait for.
 */
#[TypeScript]
final class SystemStandingData extends JournalData
{
    /**
     * @param  Option<string>  $state
     * @param  Option<string>  $notice
     * @param  Option<SystemActionData>  $action
     * @param  bool  $asks
     * @param  Option<SystemChangesData>  $changes
     */
    public function __construct(
        public readonly Option $state,
        public readonly Option $notice,
        public readonly Option $action,
        public readonly bool $asks,
        public readonly Option $changes,
    ) {}
}
