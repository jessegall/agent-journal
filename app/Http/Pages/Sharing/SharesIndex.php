<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\List\ListPage;
use App\Http\Components\List\ListPaging;
use App\Http\Pages\Page;
use App\Sharing\Data\ShareFiltersData;
use App\Sharing\Data\ShareRowData;
use App\Sharing\Enums\ShareStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Optional;

/**
 * The Shares page on the shared list recipe: the state choices and the record type, gateway and expiry fields, each
 * writing the window's query and starting the list again, the rows opening their own share, an empty state that says
 * whether a filter narrowed it and offers to clear it, and Show more while there are older ones.
 */
final readonly class SharesIndex extends Page
{
    /**
     * @param  list<ShareRowData>  $shown
     */
    public function of(ShareFiltersData $filters, array $shown, string|null $after): LayoutTree
    {
        $page = ListPage::build()
            ->title('Shares')
            ->rows($this->rowsOf($shown), static fn (LayoutRowData $row): LayoutRowData => $row)
            ->empty($this->emptyFor($filters))
            ->filteredBy($this->filtersOf($filters))
            ->paged(ListPaging::build()->after($after)->isAppend($filters->after !== null)->finish())
            ->withReader(LayoutBackData::build()->href('/sharing')->label('Shares')->finish());

        if ($filters->after === null && $after === null) {
            $page = $page->countingRows();
        }

        return $page->finish();
    }

    private function filtersOf(ShareFiltersData $filters): Component
    {
        $chosen = $filters->status instanceof ShareStatus ? $filters->status->value : '';

        $states = [
            LayoutRowData::build()
                ->key('any')
                ->label('Any')
                ->query(['state' => '', 'after' => ''])
                ->isCurrent($chosen === '')
                ->finish(),
            ...array_map(
                fn (ShareStatus $status) => LayoutRowData::build()
                    ->key($status->value)
                    ->label($status->value)
                    ->query(['state' => $status->value, 'after' => ''])
                    ->isCurrent($chosen === $status->value)
                    ->finish(),
                ShareStatus::cases(),
            ),
        ];

        return LayoutBox::build()
            ->key('filters')
            ->style(BoxStyle::Row)
            ->children(
                LayoutCollection::build()->key('state')->style(CollectionStyle::Choices)->rows($states)->finish(),
                LayoutField::build()
                    ->key('root-type')
                    ->label('Record type')
                    ->field(
                        LayoutFieldData::build()
                            ->name('rootType')
                            ->value((string) $filters->rootType)
                            ->clears(['after'])
                            ->finish(),
                    )
                    ->style(FieldStyle::Text)
                    ->finish(),
                LayoutField::build()
                    ->key('gateway')
                    ->label('Gateway')
                    ->field(
                        LayoutFieldData::build()
                            ->name('gateway')
                            ->value((string) $filters->gateway)
                            ->clears(['after'])
                            ->finish(),
                    )
                    ->style(FieldStyle::Text)
                    ->finish(),
                LayoutField::build()
                    ->key('expires-before')
                    ->label('Expires before')
                    ->field(
                        LayoutFieldData::build()
                            ->name('expiresBefore')
                            ->value((string) $filters->expiresBefore)
                            ->clears(['after'])
                            ->finish(),
                    )
                    ->style(FieldStyle::Text)
                    ->finish(),
            )
            ->finish();
    }

    /**
     * @param  list<ShareRowData>  $rows
     * @return list<LayoutRowData>
     */
    private function rowsOf(array $rows): array
    {
        return array_map(fn (
            ShareRowData $row,
        ) => LayoutRowData::build()
            ->key($row->id)
            ->label(($row->isProposal ? 'Proposal' : 'Share')." {$row->number}")
            ->value($row->status->value)
            ->detail(
                implode(' · ', array_filter([
                    $row->rootType,
                    $row->gatewayKey,
                    'expires '.CarbonImmutable::parse($row->expiresAt)->toDateString(),
                ])),
            )
            ->href("/sharing/shares/{$row->id}")
            ->finish(), $rows);
    }

    /**
     * A filter that emptied the list offers to clear every filter; shares are made from a record's own page, so an
     * unfiltered empty list only says so.
     */
    private function emptyFor(ShareFiltersData $filters): EmptyListState
    {
        if (! $this->isFiltered($filters)) {
            return EmptyListState::build()->title('No shares yet.')->finish();
        }

        return $this->nothingMatches(
            'No share matches these filters.',
            'Show all shares',
            ['state' => '', 'rootType' => '', 'gateway' => '', 'expiresBefore' => '', 'after' => ''],
        );
    }

    private function isFiltered(ShareFiltersData $filters): bool
    {
        return ! $filters->status instanceof Optional
            || $filters->rootType !== null
            || $filters->gateway !== null
            || $filters->expiresBefore !== null;
    }
}
