<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\OutlineEntryData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The rules of a design system with the yes they wait for.
 */
#[TypeScript]
final class SystemRulesData extends JournalData
{
    /**
     * @param  Option<string>  $state
     * @param  Option<string>  $notice
     * @param  Option<SystemActionData>  $action
     * @param  bool  $asks
     * @param  Option<string>  $html
     * @param  list<OutlineEntryData>  $outline
     * @param  Option<SystemChangesData>  $changes
     */
    public function __construct(
        public readonly Option $state,
        public readonly Option $notice,
        public readonly Option $action,
        public readonly bool $asks,
        public readonly Option $html,
        #[DataCollectionOf(OutlineEntryData::class)]
        public readonly array $outline,
        public readonly Option $changes,
    ) {}
}
