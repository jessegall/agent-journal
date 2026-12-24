<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\ReviewState;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last review of a check on its page: who gave it, where it stands and what it says.
 */
#[TypeScript]
final class PluginRunReviewData extends JournalData
{
    /**
     * @param  string  $id
     * @param  ReviewState  $state
     * @param  StateLabelData  $label
     * @param  string  $agent
     * @param  string  $model
     * @param  string  $time  how long it may take at most
     * @param  string  $at  when it started
     * @param  Option<string>  $summary
     * @param  list<ReviewRemarkData>  $remarks
     * @param  Option<string>  $stopHref  none once it ended, and for a viewer who may not stop it
     * @param  Option<string>  $chatHref  none for a viewer who did not start it
     */
    public function __construct(
        public readonly string $id,
        public readonly ReviewState $state,
        public readonly StateLabelData $label,
        public readonly string $agent,
        public readonly string $model,
        public readonly string $time,
        public readonly string $at,
        public readonly Option $summary,
        #[DataCollectionOf(ReviewRemarkData::class)]
        public readonly array $remarks,
        public readonly Option $stopHref,
        public readonly Option $chatHref,
    ) {}
}
