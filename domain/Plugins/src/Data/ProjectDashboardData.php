<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\AppContext\BreadcrumbData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * What the dashboard of a plugin shows of a project: its open page, when it was made, and whether a new one is on its way.
 */
#[TypeScript]
final class ProjectDashboardData extends JournalData
{
    /**
     * @param  string  $projectId
     * @param  string  $pluginId
     * @param  string  $pluginName
     * @param  list<DashboardTabData>  $tabs
     * @param  Option<string>  $title  of the open page; none before the first dashboard
     * @param  Option<BreadcrumbData>  $parent  the page the way back leads to
     * @param  list<DashboardBlockData>  $blocks
     * @param  Option<string>  $madeAt
     * @param  Option<string>  $newerCheckAt  when a check ended after it was made
     * @param  Option<string>  $busySince
     * @param  Option<string>  $failure  why the newest try gave no dashboard
     * @param  Option<string>  $refreshHref  none for who may not start a check
     */
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $pluginId,
        public readonly string $pluginName,
        #[DataCollectionOf(DashboardTabData::class)]
        public readonly array $tabs,
        public readonly Option $title,
        public readonly Option $parent,
        #[TypeScriptType('list<'.DashboardBlockData::ANY_BLOCK.'>')]
        public readonly array $blocks,
        public readonly Option $madeAt,
        public readonly Option $newerCheckAt,
        public readonly Option $busySince,
        public readonly Option $failure,
        public readonly Option $refreshHref,
    ) {}
}
