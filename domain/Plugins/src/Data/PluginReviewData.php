<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A release as its owner reviews it before approving it: its name, version and source, where it stands, what it brings,
 * the default of each setting, and what an approval is sent with.
 */
#[TypeScript]
final class PluginReviewData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $version
     * @param  string  $source
     * @param  string  $place
     * @param  list<PluginFactData>  $origin  the address, tag or branch and exact commit an approval counts for
     * @param  StateLabelData  $state
     * @param  PluginContentsData  $contents
     * @param  list<PluginFactData>  $settings
     * @param  Option<PluginApprovalData>  $approval  none for a release that is no longer waiting
     */
    public function __construct(
        public readonly string $name,
        public readonly string $version,
        public readonly string $source,
        public readonly string $place,
        #[DataCollectionOf(PluginFactData::class)]
        public readonly array $origin,
        public readonly StateLabelData $state,
        public readonly PluginContentsData $contents,
        #[DataCollectionOf(PluginFactData::class)]
        public readonly array $settings,
        public readonly Option $approval,
    ) {}
}
