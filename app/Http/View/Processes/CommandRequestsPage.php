<?php

declare(strict_types=1);

namespace App\Http\View\Processes;

use App\Http\Requests\Processes\CommandRequestsRequest;
use App\Processes\Data\BundleListPartData;
use App\Processes\Data\BundleRowData;
use App\Processes\Data\ClassificationRuleRowData;
use App\Processes\Data\RequestRowData;
use App\Processes\Enums\RequestSort;
use App\Shell\CommandRuleRegistry;
use App\Shell\Data\RuleBundle;
use App\Shell\Enums\RequestStatus;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\CommandRequest;
use App\Shell\Models\ModuleRuleBundle;
use App\Shell\ProjectRules;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The command requests page: the requests waiting for review by the list's filters, the project's own rules, and the
 * rule bundles still waiting for approval.
 */
#[TypeScript]
final class CommandRequestsPage extends Data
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

        #[Hidden, FromContainer(CommandRequestsRequest::class)]
        public readonly CommandRequestsRequest $request,
        #[Hidden, FromContainer(CommandRuleRegistry::class)]
        public readonly CommandRuleRegistry $registry,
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
        $matching = CommandRequest::query();

        if ($this->search !== null) {
            $matching->withOperation($this->search);
        }

        if ($this->status !== null) {
            $matching->withStatus($this->status);
        }

        $matching = $this->sort->apply($matching);
        $total = (clone $matching)->count();
        $lastPage = min(CommandRequestsRequest::LAST_PAGE, max(1, (int) ceil($total / self::PAGE_SIZE)));
        $page = min($this->request->page(), $lastPage);

        $rows = $matching->forPage($page, self::PAGE_SIZE)->get()->map(
            fn (CommandRequest $request) => self::rowOf($request),
        );
        $requestRows = array_values($rows->all());

        return new RequestList(
            $requestRows,
            $total,
            $page,
            $lastPage,
            $total > 0 || CommandRequest::query()->exists(),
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
            fn (RuleBundle $bundle) => ! array_any($activated, fn (ModuleRuleBundle $row) => $row->approves($bundle)),
        );

        return BundleListPartData::from(['bundles' => array_values(array_map(BundleRowData::fromBundle(...), $waiting))]);
    }

    private static function rowOf(CommandRequest $request): RequestRowData
    {
        $address = route('processes.command-request', ['request' => $request->id], false);

        return RequestRowData::fromRequest($request, $address);
    }
}
