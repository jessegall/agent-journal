<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Attributes\RawData;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Models\Plugin;
use Illuminate\Support\Carbon;

/**
 * One exact release of a plugin.
 */
#[Generated('resource-shapes')]
final class PluginReleaseResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $pluginId
     * @param  string  $version
     * @param  Option<string>  $commit
     * @param  int  $manifestVersion
     * @param  int  $protocolVersion
     * @param  string  $digest
     * @param  array<string, mixed>  $manifest
     * @param  list<string>  $capabilities
     * @param  Option<CarbonImmutable>  $approvedAt
     * @param  Option<CarbonImmutable>  $revokedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  PluginSourceType  $sourceType
     * @param  string  $sourceLocation
     * @param  Option<string>  $sourceRevision
     * @param  Option<PluginResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $pluginId,
        public readonly string $version,
        public readonly Option $commit,
        public readonly int $manifestVersion,
        public readonly int $protocolVersion,
        public readonly string $digest,
        #[RawData('the manifest as the plugin wrote it')]
        public readonly array $manifest,
        public readonly array $capabilities,
        public readonly Option $approvedAt,
        public readonly Option $revokedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly PluginSourceType $sourceType,
        public readonly string $sourceLocation,
        public readonly Option $sourceRevision,
        #[RelatedResourceOf(Plugin::class)]
        public readonly Option $root,
    ) {}
}
