<?php

declare(strict_types=1);

namespace Domain\Documents\Repositories;

use App\Records\Contracts\RecordRepository;
use App\Support\Data\TextSelection;
use Domain\Documents\Contracts\Reports\ReportRepository as ReportResolverContract;
use Domain\Documents\Data\DocumentFilters;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\PublicationList;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Data\RecordText;
use Domain\Documents\Data\ReportView;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Enums\EditingStatus;
use Domain\Documents\Exceptions\ReportMissing;
use Domain\Documents\Models\Report;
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
    public function __construct(private RecordRepository $records) {}

    public function list(DocumentFilters $filters): PublicationList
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
        $reports = Report::query()->whereKey($ids)->get();

        if ($words === '') {
            return $reports->mapWithKeys(fn (Report $report) => [$report->id => $report->card])->all();
        }

        return $reports->mapWithKeys(fn (Report $report) => [$report->id => $report->searchResult($words)])->all();
    }

    /**
     * @return Builder<Report>
     */
    private function matching(DocumentFilters $filters): Builder
    {
        $words = $filters->searchWords();

        return Report::query()->sharedPublished()->inAttention($filters->attention->state())
            ->when($filters->searches(), fn (Builder $query) => $query->matchingText($words->get()));
    }

    public function read(int $number, TextSelection $selection): RecordText
    {
        $report = self::published($number);

        return TextRepository::read("report {$number}", $report, $selection);
    }

    public function openCount(): int
    {
        return Report::query()->sharedPublished()->inAttention(AttentionStatus::Active)->count();
    }

    public function show(int $number): ReportView
    {
        return self::published($number)->view;
    }

    public function inspect(int $number): RecordInspection
    {
        $report = self::published($number);

        return RecordInspection::from([
            'label' => "report {$number}",
            'attention' => $report->attention,
            'editing' => ['status' => EditingStatus::Free],
            'settlements' => $report->settlements(),
            'closes' => [],
            'links' => $this->records->linkedCards($report),
        ]);
    }

    public function links(int $number): array
    {
        $report = self::published($number);

        return $this->records->linkedCards($report);
    }

    /**
     * The published report with that number; refused when it is missing or hidden.
     *
     * @throws ReportMissing
     */
    public static function published(int|string $reference): Report
    {
        $reports = Report::query()->sharedPublished();

        if (is_int($reference)) {
            return $reports->where('number', $reference)->firstOr(ReportMissing::throwing()->numbered($reference));
        }

        return $reports->whereKey($reference)->firstOr(ReportMissing::throwing()->identified($reference));
    }

    /**
     * Each report of the page as its card, or as a search result that shows where the words matched.
     *
     * @param  Collection<int, Report>  $page
     * @return Collection<int, mixed>
     */
    private function recordsOf(Collection $page, DocumentFilters $filters): Collection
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
        DocumentFilters $filters,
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
}
