<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whose yes given ahead approved a plan, and the record it was about.
 */
#[TypeScript]
final class PlanYesData extends JournalData
{
    /**
     * @param  string  $label  such as Approved ahead by Robin
     * @param  string  $approvedAt  when the yes was given
     * @param  string  $recordLabel  the word before the record
     * @param  Option<string>  $title  the record's own title, none once it is gone for the one who looks
     * @param  Option<string>  $href  the record's page
     * @param  string  $takenBackLabel  the word before the time the yes was taken back
     * @param  Option<string>  $withdrawnAt  when the yes was taken back
     */
    public function __construct(
        public readonly string $label,
        public readonly string $approvedAt,
        public readonly string $recordLabel,
        public readonly Option $title,
        public readonly Option $href,
        public readonly string $takenBackLabel,
        public readonly Option $withdrawnAt,
    ) {}
}
