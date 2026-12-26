<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One plugin on its page: its name, what stands under it, whether any project uses it, a newer release that waits, its
 * projects and releases and what its release brings.
 */
#[TypeScript]
final class PluginRecordData extends JournalData implements Contextual
{
    /**
     * @param  string  $name
     * @param  string  $version
     * @param  string  $source
     * @param  CarbonImmutable  $addedAt
     * @param  bool  $canTurnOn
     * @param  Option<PluginLineData>  $waiting  the newest release, while it waits for the owner or for a project
     * @param  list<PluginProjectData>  $projects
     * @param  list<PluginReleaseLineData>  $releases
     * @param  PluginContentsData  $contents
     * @param  Option<PluginUpdateCheckData>  $updateCheck
     * @param  Option<MenuReferenceData>  $contextMenu
     */
    public function __construct(
        public readonly string $name,
        public readonly string $version,
        public readonly string $source,
        public readonly CarbonImmutable $addedAt,
        public readonly bool $canTurnOn,
        public readonly Option $waiting,
        #[DataCollectionOf(PluginProjectData::class)]
        public readonly array $projects,
        #[DataCollectionOf(PluginReleaseLineData::class)]
        public readonly array $releases,
        public readonly PluginContentsData $contents,
        public readonly Option $updateCheck,
        public readonly Option $contextMenu,
    ) {}
}
