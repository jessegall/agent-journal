<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ShellRequests;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Pages\ShellRequests\Resolvers\ShellRequestBundlesDataResolver;
use App\Deprecated\Http\Pages\ShellRequests\Resolvers\ShellRequestRuleItemsDataResolver;
use App\Deprecated\Http\Pages\ShellRequests\Resolvers\ShellRequestsDataResolver;
use App\Deprecated\Http\Pages\ShellRequests\Resolvers\ShellRequestSearchDataResolver;
use App\Deprecated\Http\Pages\ShellRequests\Resolvers\ShellRequestSortDataResolver;
use App\Deprecated\Http\Pages\ShellRequests\Resolvers\ShellRequestStatusDataResolver;
use App\Deprecated\Http\View\Processes\RequestList;
use App\Deprecated\Processes\Data\BundleListSectionData;
use App\Deprecated\Processes\Data\ClassificationRuleListItemData;
use App\Deprecated\Processes\Enums\RequestSort;
use App\Deprecated\Shell\Enums\RequestStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The command requests waiting for review and the rules of the selected project.
 *
 * @deprecated
 */
#[TypeScript]
final class ShellRequestsPage extends PageObject
{
    public const string COMPONENT = 'processes/ShellRequests';

    /**
     * @param  ClosureLazy|list<ClassificationRuleListItemData>  $ruleItems
     */
    public function __construct(
        #[DataResolver(ShellRequestSearchDataResolver::class)]
        public readonly string|null $search,
        #[DataResolver(ShellRequestStatusDataResolver::class)]
        public readonly ClosureLazy|RequestStatus|null $status,
        #[DataResolver(ShellRequestSortDataResolver::class)]
        public readonly ClosureLazy|RequestSort $sort,
        #[DataResolver(ShellRequestsDataResolver::class)]
        public readonly ClosureLazy|RequestList $requests,
        #[DataCollectionOf(ClassificationRuleListItemData::class), DataResolver(ShellRequestRuleItemsDataResolver::class)]
        public readonly ClosureLazy|array $ruleItems,
        #[DataResolver(ShellRequestBundlesDataResolver::class)]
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
