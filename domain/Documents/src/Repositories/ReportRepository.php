<?php

declare(strict_types=1);

namespace Domain\Documents\Repositories;

use App\Records\Contracts\RecordRepository;
use App\Support\Data\TextSelection;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Contracts\Reports\ReportRepository as ReportResolverContract;
use Domain\Documents\Data\DocumentListSelection;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\PublicationList;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Data\RecordText;
use Domain\Documents\Data\ReportView;
use Domain\Documents\Enums\EditingStatus;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\PublishedReportResolver;
use Domain\Documents\Resolvers\ReportResolver;
use Domain\Documents\Support\Repositories\TextRepository;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as ModelCollection;
use Illuminate\Support\Collection;

/**
 * The filed reports, newest first, a page at a time.
 */
#[Scoped]
final readonly class ReportRepository implements ReportResolverContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ReportResolver $report,

        // ----------[ Dependencies ]----------

        private RecordRepository $records,

    ) {}

    public function list(DocumentListSelection $filters): PublicationList
    {
        $size = $filters->pageSize()->records;

        $matches = $this->matching($filters);

        $reports = (clone $matches)
            ->when(
                $filters->after !== null,
                fn (Builder $query) => $query->where('id', '<', $filters->after),
                fn (Builder $query) => $query->offset(($filters->page - 1) * $size),
            )
            ->newestFirst()
            ->limit($size + 1)
            ->get();

        return $this->publicationPage($reports, $matches, $filters, $size);
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, PublicationCard>
     */
    public function cardsOf(array $ids, string $words): array
    {
        $reports = ReportResolver::collection(...$ids)->resolve();

        if (! $this->hasWords($words)) {
            return $reports->mapWithKeys(fn (Report $report) => [$report->id => $report->card])->all();
        }

        return $reports->mapWithKeys(fn (Report $report) => [$report->id => $report->searchResult($words)])->all();
    }

    /**
     * @return Builder<Report>
     */
    private function matching(DocumentListSelection $filters): Builder
    {
        $words = $filters->searchWords();

        return Report::query()->sharedPublished()->inAttention($filters->attention->state())
            ->when($filters->searches(), fn (Builder $query) => $query->matchingText($words->get()));
    }

    public function read(int $number, TextSelection $selection): RecordText
    {
        $report = PublishedReportResolver::of($number)->resolve();

        return TextRepository::read("report {$number}", $report, $selection);
    }

    public function openCount(): int
    {
        return $this->report->countOpen()->resolve();
    }

    public function show(int $number): ReportView
    {
        return PublishedReportResolver::of($number)->resolve()->view;
    }

    public function inspect(int $number): RecordInspection
    {
        $report = PublishedReportResolver::of($number)->resolve();

        return RecordInspection::from([
            'label' => "report {$number}",
            'attention' => $report->attention,
            'editing' => ['status' => EditingStatus::Free],
            'settlements' => DocumentRepository::settlementCardsOf($report::linkType(), $report->id),
            'closes' => [],
            'links' => $this->records->linkedCards($report),
        ]);
    }

    public function links(int $number): array
    {
        $report = PublishedReportResolver::of($number)->resolve();

        return $this->records->linkedCards($report);
    }

    /**
     * Each report of the page as its card, or as a search result that shows where the words matched.
     *
     * @param  Collection<int, Report>  $page
     * @return Collection<int, mixed>
     */
    private function recordsOf(Collection $page, DocumentListSelection $filters): Collection
    {
        if (! $filters->searches()) {
            return $page->map(fn (Report $report) => $report->card);
        }

        $words = $filters->searchWords()->get();

        return $page->map(fn (Report $report) => $report->searchResult($words));
    }

    /**
     * @param  ModelCollection<int, Report>  $reports
     * @param  Builder<Report>  $matches
     */
    private function publicationPage(
        ModelCollection $reports,
        Builder $matches,
        DocumentListSelection $filters,
        int $size,
    ): PublicationList {
        $page = $reports->take($size);

        $founds = $this->recordsOf($page, $filters);

        $listed = array_values($founds->all());
        $lastId = $page->last()?->id;
        $fetchedCount = $reports->count();
        $total = $matches->count();

        return PublicationList::ofPage($listed, $filters->page, $fetchedCount, $size, $lastId, $total);
    }

    /** @phpstan-assert-if-true !'' $words */
    private function hasWords(string $words): bool
    {
        return $words !== '';
    }
}
