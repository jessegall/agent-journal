<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\AppContext\BreadcrumbData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * What the dashboard of a plugin shows of a project: its open page, when it was made, and whether a new one is on its way.
 */
#[TypeScript]
final class ProjectDashboardData extends JournalData
{
    /**
     * @param  string  $pluginName
     * @param  string  $projectName
     * @param  string  $href  of the dashboard at the place it is shown; one of its pages adds its key
     * @param  string  $wideHref  of the open page over the whole width
     * @param  list<DashboardTabData>  $tabs
     * @param  Option<string>  $title  of the open page; none before the first dashboard
     * @param  list<BreadcrumbData>  $parents  the pages above the open one, the first one first
     * @param  list<DashboardBlockData>  $blocks
     * @param  Option<string>  $madeAt
     * @param  Option<string>  $newerCheckAt  when a check ended after it was made
     * @param  Option<string>  $busySince
     * @param  Option<string>  $failure  why the newest try gave no dashboard
     * @param  Option<string>  $refreshHref  none for who may not start a check
     */
    public function __construct(
        public readonly string $pluginName,
        public readonly string $projectName,
        public readonly string $href,
        public readonly string $wideHref,
        #[DataCollectionOf(DashboardTabData::class)]
        public readonly array $tabs,
        public readonly Option $title,
        #[DataCollectionOf(BreadcrumbData::class)]
        public readonly array $parents,
        #[TypeScriptType('list<'.DashboardBlockData::ANY_BLOCK.'>')]
        public readonly array $blocks,
        public readonly Option $madeAt,
        public readonly Option $newerCheckAt,
        public readonly Option $busySince,
        public readonly Option $failure,
        public readonly Option $refreshHref,
    ) {}
}
