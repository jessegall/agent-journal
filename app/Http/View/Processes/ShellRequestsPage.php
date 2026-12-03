<?php

declare(strict_types=1);

namespace App\Http\View\Processes;

use App\Http\Requests\Processes\ShellRequestsRequest;
use App\Processes\Data\BundleListPartData;
use App\Processes\Data\BundleRowData;
use App\Processes\Enums\RequestSort;
use App\Processes\Resources\ClassificationRuleRowData;
use App\Processes\Resources\RequestRowData;
use App\Shell\Dtos\RuleBundle;
use App\Shell\Enums\RequestStatus;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\ModuleRuleBundle;
use App\Shell\Models\ShellRequest;
use App\Shell\ProjectRules;
use App\Shell\ShellRuleRegistry;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The command requests page: the requests waiting for review by the list's filters, the project's own rules, and the
 * rule bundles still waiting for approval.
 */
#[TypeScript]
final class ShellRequestsPage extends Resource
{
    private const int PAGE_SIZE = 25;

    private const int RULES = 200;

    public readonly string|null $search;

    public readonly RequestStatus|null $status;

    public readonly RequestSort $sort;

    public readonly Lazy|RequestList $requests;

    /**
     * @var list<ClassificationRuleRowData>
     */
    #[DataCollectionOf(ClassificationRuleRowData::class)]
    public readonly Lazy|array $rules;

    public readonly Lazy|BundleListPartData $bundles;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ShellRequestsRequest::class)]
        public readonly ShellRequestsRequest $request,
        #[Hidden, FromContainer(ShellRuleRegistry::class)]
        public readonly ShellRuleRegistry $registry,
        #[Hidden, FromContainer(ProjectRules::class)]
        public readonly ProjectRules $approved,
    ) {
        $this->search = $this->request->search();
        $this->status = $this->request->status();
        $this->sort = $this->request->sort();
        $this->requests = Lazy::closure(fn () => $this->resolveRequests());
        $this->rules = Lazy::closure(fn () => $this->resolveRules());
        $this->bundles = Lazy::closure(fn () => $this->resolveBundles());
    }

    // ----------[ Resolvers ]----------

    /**
     * A page past the last shows the last one there is.
     */
    private function resolveRequests(): RequestList
    {
        $matching = ShellRequest::query();

        if ($this->search !== null) {
            $matching->withOperation($this->search);
        }

        if ($this->status !== null) {
            $matching->withStatus($this->status);
        }

        $matching = $this->sort->apply($matching);
        $total = (clone $matching)->count();
        $lastPage = min(ShellRequestsRequest::LAST_PAGE, max(1, (int) ceil($total / self::PAGE_SIZE)));
        $page = min($this->request->page(), $lastPage);

        $rows = $matching->forPage($page, self::PAGE_SIZE)->get()->map(
            fn (ShellRequest $request) => self::rowOf($request),
        );

        $requestRows = array_values($rows->all());

        return new RequestList(
            $requestRows,
            $total,
            $page,
            $lastPage,
            $total > 0 || ShellRequest::query()->exists(),
            RequestStatus::cases(),
        );
    }

    /**
     * @return list<ClassificationRuleRowData>
     */
    private function resolveRules(): array
    {
        $rules = ClassificationRule::query()->limit(self::RULES)->get()->map(ClassificationRuleRowData::fromRule(...));

        return array_values($rules->all());
    }

    private function resolveBundles(): BundleListPartData
    {
        $activated = $this->approved->approvedBundles();

        $waiting = array_filter(
            $this->registry->bundles(),
            fn (RuleBundle $bundle) => $this->isUnapproved($bundle, $activated),
        );

        return BundleListPartData::from(['bundles' => array_values(array_map(BundleRowData::fromBundle(...), $waiting))]);
    }

    private static function rowOf(ShellRequest $request): RequestRowData
    {
        $address = route('processes.shell-request', ['request' => $request->id], false);

        return RequestRowData::fromRequest($request, $address);
    }

    /**
     * @param  list<ModuleRuleBundle>  $activated
     */
    private function isUnapproved(RuleBundle $bundle, array $activated): bool
    {
        return ! array_any($activated, fn (ModuleRuleBundle $row) => $row->approves($bundle));
    }
}
