<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Plugins\Data\Builders\PluginRunReviewDataBuilder;
use Domain\Plugins\Enums\ReviewStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last review of a check on its page: who gave it, where it stands and what it says.
 */
#[Buildable]
#[TypeScript]
final class PluginRunReviewData extends JournalData
{
    use PluginRunReviewDataBuilder;

    /**
     * @param  string  $id
     * @param  ReviewStatus  $state
     * @param  StateLabelData  $label
     * @param  string  $agent
     * @param  string  $model
     * @param  string  $time  how long it may take at most
     * @param  CarbonImmutable  $at  when it started
     * @param  Option<string>  $summary
     * @param  list<ReviewRemarkData>  $remarks
     * @param  Option<string>  $stopHref  none once it ended, and for a viewer who may not stop it
     * @param  Option<string>  $chatHref  none for a viewer who did not start it
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ReviewStatus $state,
        public readonly StateLabelData $label,
        public readonly string $agent,
        public readonly string $model,
        public readonly string $time,
        public readonly CarbonImmutable $at,
        public readonly Option $summary,
        #[DataCollectionOf(ReviewRemarkData::class)]
        public readonly array $remarks,
        public readonly Option $stopHref,
        public readonly Option $chatHref,
    ) {}
}
