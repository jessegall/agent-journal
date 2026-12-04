<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestListResolver;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestRulesResolver;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestSearchResolver;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestSortResolver;
use App\Http\Pages\ShellRequests\Resolvers\ShellRequestStatusResolver;
use App\Http\Pages\ShellRequests\Resolvers\UnapprovedBundlesResolver;
use App\Http\View\Processes\RequestList;
use App\Processes\Data\BundleListPartData;
use App\Processes\Data\ClassificationRuleRowData;
use App\Processes\Enums\RequestSort;
use App\Shell\Enums\RequestStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The command requests waiting for review and the rules of the selected project.
 */
#[TypeScript]
final class ShellRequestsPage extends PageObject
{
    public const string COMPONENT = 'processes/ShellRequests';

    /**
     * @param  Lazy|list<ClassificationRuleRowData>  $rules
     */
    public function __construct(
        #[Resolver(ShellRequestSearchResolver::class)]
        public readonly string|null $search,
        #[Resolver(ShellRequestStatusResolver::class)]
        public readonly RequestStatus|null $status,
        #[Resolver(ShellRequestSortResolver::class)]
        public readonly RequestSort $sort,
        #[Resolver(ShellRequestListResolver::class, isLazy: true)]
        public readonly Lazy|RequestList $requests,
        #[DataCollectionOf(ClassificationRuleRowData::class), Resolver(ShellRequestRulesResolver::class, isLazy: true)]
        public readonly Lazy|array $rules,
        #[Resolver(UnapprovedBundlesResolver::class, isLazy: true)]
        public readonly Lazy|BundleListPartData $bundles,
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
