<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a release brings: what it may do, its checks, its skills, the tools it adds and its details.
 */
#[TypeScript]
final class PluginContentsData extends JournalData
{
    /**
     * @param  list<PluginRightData>  $rights
     * @param  list<PluginCheckData>  $checks
     * @param  list<string>  $skills
     * @param  list<PluginToolData>  $tools
     * @param  list<PluginFactData>  $details  where it came from and its exact copy
     */
    public function __construct(
        #[DataCollectionOf(PluginRightData::class)]
        public readonly array $rights,
        #[DataCollectionOf(PluginCheckData::class)]
        public readonly array $checks,
        public readonly array $skills,
        #[DataCollectionOf(PluginToolData::class)]
        public readonly array $tools,
        #[DataCollectionOf(PluginFactData::class)]
        public readonly array $details,
    ) {}
}
