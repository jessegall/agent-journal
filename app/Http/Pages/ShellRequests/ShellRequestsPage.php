<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests;

use App\Http\Attributes\ResolvedBy;
use App\Http\Pages\PageObject;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestBundlesResolver;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestRuleItemsResolver;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestSearchResolver;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestSortResolver;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestsResolver;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestStatusResolver;
use App\Http\View\Processes\RequestList;
use App\Processes\Data\BundleListSectionData;
use App\Processes\Data\ClassificationRuleListItemData;
use App\Processes\Enums\RequestSort;
use App\Shell\Enums\RequestStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The command requests waiting for review and the rules of the selected project.
 */
#[TypeScript]
final class ShellRequestsPage extends PageObject
{
    public const string COMPONENT = 'processes/ShellRequests';

    /**
     * @param  ClosureLazy|list<ClassificationRuleListItemData>  $ruleItems
     */
    public function __construct(
        #[ResolvedBy(ShellRequestSearchResolver::class)]
        public readonly string|null $search,
        #[ResolvedBy(ShellRequestStatusResolver::class)]
        public readonly ClosureLazy|RequestStatus|null $status,
        #[ResolvedBy(ShellRequestSortResolver::class)]
        public readonly ClosureLazy|RequestSort $sort,
        #[ResolvedBy(ShellRequestsResolver::class)]
        public readonly ClosureLazy|RequestList $requests,
        #[DataCollectionOf(ClassificationRuleListItemData::class), ResolvedBy(ShellRequestRuleItemsResolver::class)]
        public readonly ClosureLazy|array $ruleItems,
        #[ResolvedBy(ShellRequestBundlesResolver::class)]
        public readonly ClosureLazy|BundleListSectionData $bundles,
    ) {}

    public function title(): string
    {
        return 'Command review';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
