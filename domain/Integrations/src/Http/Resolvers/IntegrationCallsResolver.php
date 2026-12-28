<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\ListFiltersData;
use App\Http\Data\ListPagePagerData;
use App\Http\Data\PageLinkData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Support\ListPageAddress;
use Domain\Integrations\Data\IntegrationCallListData;
use Domain\Integrations\Enums\CallFilter;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Http\Support\IntegrationCallReader;
use Override;

/**
 * Reads a page of the calls of an integration, narrowed to the outcome the address names. The list of integrations beside
 * it has the usual names in the address, so the calls have their own.
 *
 * @implements PageResolver<IntegrationCallListData>
 */
final readonly class IntegrationCallsResolver implements PageResolver, PlacedResolver
{
    /**
     * How many calls a page holds.
     */
    private const int PAGE_SIZE = 50;

    /**
     * The name in the address of the outcome the calls are narrowed to.
     */
    private const string OUTCOME = 'outcome';

    /**
     * The name in the address of the page of the calls.
     */
    private const string PAGE = 'calls';

    public function __construct(
        private IntegrationRequest $request,
        private IntegrationCallReader $calls,
        private ListPageAddress $address,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::of($this->request->account());
    }

    /**
     * The calls, the newest first.
     */
    #[Override]
    public function resolve(): IntegrationCallListData
    {
        $account = $this->request->account();
        $calls = $this->calls->callsOf($account);

        $this->chosenFilter()->filter($calls);

        $page = max(1, (int) $this->address->groupValue(self::PAGE));
        $found = $calls->paginate(self::PAGE_SIZE, pageName: self::PAGE, page: $page)->withQueryString();

        return IntegrationCallListData::from([
            'backHref' => route('integrations.show', $account->id),
            'backLabel' => $account->displayName(),
            'calls' => $this->calls->linesOf($found->getCollection()),
            'filters' => $this->filters(),
            'pager' => ListPagePagerData::fromPaginator($found),
        ]);
    }

    /**
     * The outcome the address names, or every call.
     */
    private function chosenFilter(): CallFilter
    {
        return Option::fromValue(CallFilter::tryFrom($this->address->groupValue(self::OUTCOME)))
            ->getOrElse(CallFilter::All);
    }

    /**
     * The links to the calls with each outcome.
     */
    private function filters(): ListFiltersData
    {
        $choices = array_map($this->choiceOf(...), CallFilter::cases());

        return ListFiltersData::ofChoices($this->address->linkWith([]), $choices, new None());
    }

    /**
     * The link that shows the calls with the outcome, from the first page on.
     */
    private function choiceOf(CallFilter $filter): PageLinkData
    {
        $outcome = $filter->is(CallFilter::All) ? null : $filter->value;

        $href = $this->address->linkWith([
            self::OUTCOME => $outcome,
            self::PAGE => null,
        ]);

        return PageLinkData::of($filter->label(), $href, $this->chosenFilter()->is($filter));
    }
}
