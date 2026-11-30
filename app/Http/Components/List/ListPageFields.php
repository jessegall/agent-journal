<?php

declare(strict_types=1);

namespace App\Http\Components\List;

use App\Exceptions\LayoutRefused;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Box\LayoutSplitData;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Menu\LayoutMenu;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Tabs\LayoutTabData;
use App\Http\Components\Tabs\Tabs;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Navigation\Layout\LayoutMenuData;
use App\Web\Creation\Exceptions\MissingFields;
use App\Web\Enums\ReaderWidth;

final class ListPageFields
{
    private string $title;

    private LayoutTableData $table;

    private EmptyListState $empty;

    private int|null $total = null;

    private bool $isTotalDerived = false;

    /** @var list<Component> */
    private array $filters = [];

    /** @var list<LayoutTabData> */
    private array $tabs = [];

    /** @var list<LayoutRowData> */
    private array $views = [];

    private Component|null $search = null;

    private Component|null $creation = null;

    private ListPaging|null $paging = null;

    private LayoutBackData|null $back = null;

    private ReaderWidth $readerWidth = ReaderWidth::Standard;

    /** @var list<Component> */
    private array $reader = [];

    public function title(string $title): self
    {
        return clone ($this, ['title' => $title]);
    }

    /**
     * @template TRecord
     *
     * @param  iterable<TRecord>  $records
     * @param  callable(TRecord): LayoutRowData  $map
     */
    public function rows(iterable $records, callable $map): self
    {
        return clone ($this, ['table' => LayoutTableData::build()->rows($records, $map)->finish()]);
    }

    public function empty(EmptyListState $empty): self
    {
        return clone ($this, ['empty' => $empty]);
    }

    /**
     * Announces the total of the list; leave it out when the response supplies none.
     */
    public function counting(int $total): self
    {
        return clone ($this, ['total' => $total, 'isTotalDerived' => false]);
    }

    /**
     * Announces the total of a list that shows every row it has: the number of its rows.
     */
    public function countingRows(): self
    {
        return clone ($this, ['isTotalDerived' => true]);
    }

    public function filteredBy(Component ...$filters): self
    {
        return clone ($this, ['filters' => array_values($filters)]);
    }

    /**
     * The tabs above the rows; the rows handed in are those of the chosen tab.
     */
    public function withTabs(LayoutTabData ...$tabs): self
    {
        return clone ($this, ['tabs' => array_values($tabs)]);
    }

    /**
     * The views of the same records, such as List and Graph, as choices beside the title; each sets the window's query.
     */
    public function withViews(LayoutRowData ...$views): self
    {
        return clone ($this, ['views' => array_values($views)]);
    }

    /**
     * A search field at the end of the header, writing the window's query.
     */
    public function searching(string $label, LayoutFieldData $field): self
    {
        return clone ($this, ['search' => LayoutField::build()
            ->key('search')
            ->label($label)
            ->field($field)
            ->finish()]);
    }

    /**
     * The creation the viewer may use, drawn at the end of the header.
     */
    public function creating(string $label, LayoutActionData $action): self
    {
        return clone ($this, ['creation' => LayoutAction::build()
            ->asCreation()
            ->key('creation')
            ->label($label)
            ->action($action)
            ->finish()]);
    }

    /**
     * The creation the viewer may use when it opens a dialog: the dialog part, whose opener stands in the header; with
     * several, such as one for each kind of record, they stand side by side.
     */
    public function creatingWith(Component ...$creations): self
    {
        return clone ($this, ['creation' => count($creations) === 1
            ? $creations[0]
            : LayoutBox::build()->key('creation')->style(BoxStyle::Row)->children(...$creations)->finish()]);
    }

    /**
     * The creation the viewer may use when it is a menu, such as plain and guided entry.
     */
    public function creatingFromMenu(LayoutMenuData $menu): self
    {
        return clone ($this, ['creation' => LayoutMenu::from(['key' => 'creation', 'menu' => $menu])]);
    }

    public function paged(ListPaging $paging): self
    {
        return clone ($this, ['paging' => $paging]);
    }

    /**
     * Splits the page into the index and its reader. An address that names a record gives its parts, shown alone in a
     * narrow container with Back to the list; an index address gives none, shows the list, and has Nothing selected.
     */
    public function withReader(LayoutBackData $back, Component ...$parts): self
    {
        return clone ($this, ['back' => $back, 'reader' => array_values($parts)]);
    }

    public function withReaderWidth(ReaderWidth $width): self
    {
        return clone ($this, ['readerWidth' => $width]);
    }

    public function finish(): LayoutTree
    {
        if (! isset($this->title, $this->table, $this->empty)) {
            throw MissingFields::forType(ListPage::class, 'title', 'rows', 'empty');
        }

        if ($this->paging?->isCursor && count($this->table->rows) > LayoutCollection::ROW_LIMIT) {
            throw LayoutRefused::tooManyRows('rows', count($this->table->rows), LayoutCollection::ROW_LIMIT);
        }

        if ($this->table->rows === [] && $this->reader === [] && $this->empty->fillsPage && ! $this->paging?->isAppend) {
            return LayoutTree::build()
                ->root(
                    LayoutBox::build()
                        ->key('index')
                        ->style(BoxStyle::Page)
                        ->children($this->header(), $this->empty->page())
                        ->finish(),
                )
                ->finish();
        }

        $parts = [
            ...$this->filters,
            $this->content(),
        ];

        if (! $this->back instanceof LayoutBackData) {
            return LayoutTree::build()
                ->root(
                    LayoutBox::build()
                        ->key('list')
                        ->style(BoxStyle::Page)
                        ->children($this->header(), ...$parts)
                        ->finish(),
                )
                ->finish();
        }

        $split = $this->reader === []
            ? LayoutSplitData::build()->asShowingList()->readerWidth($this->readerWidth)->finish()
            : LayoutSplitData::build()
                ->asShowingReader()
                ->back($this->back)
                ->readerWidth($this->readerWidth)
                ->finish();

        return LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('index')
                    ->style(BoxStyle::Page)
                    ->children(
                        $this->header(),
                        LayoutBox::build()
                            ->asSplit()
                            ->key('split')
                            ->split($split)
                            ->list(
                                LayoutBox::build()
                                    ->key('list')
                                    ->style(BoxStyle::PageList)
                                    ->children(...$parts)
                                    ->finish(),
                            )
                            ->reader(...$this->readerParts())
                            ->finish(),
                    )
                    ->finish(),
            )
            ->finish();
    }

    private function header(): Component
    {
        $parts = [LayoutText::build()
            ->key('title')
            ->text($this->title)
            ->style(TextStyle::Heading)
            ->finish()];

        $total = $this->isTotalDerived ? count($this->table->rows) : $this->total;

        if ($total !== null) {
            $parts[] = LayoutText::build()
                ->key('count')
                ->text((string) $total)
                ->style(TextStyle::Muted)
                ->finish();
        }

        if ($this->views !== []) {
            $parts[] = LayoutCollection::build()
                ->key('views')
                ->style(CollectionStyle::Choices)
                ->rows($this->views)
                ->finish();
        }

        foreach ([
            $this->search,
            $this->creation,
        ] as $part) {
            if ($part instanceof Component) {
                $parts[] = $part;
            }
        }

        return LayoutBox::build()->key('header')->style(BoxStyle::PageHead)->children(...$parts)->finish();
    }

    private function content(): Component
    {
        $shown = LayoutBox::build()
            ->key('content')
            ->style(BoxStyle::Stack)
            ->children(...$this->shownParts())
            ->finish();

        if ($this->tabs === []) {
            return $shown;
        }

        return Tabs::from(['key' => 'tabs', 'choices' => $this->tabs, 'shown' => $shown]);
    }

    /**
     * @return list<Component>
     */
    private function shownParts(): array
    {
        if ($this->table->rows === []) {
            if ($this->paging?->isAppend) {
                return [LayoutCollection::build()
                    ->key(LayoutTableData::ROWS_KEY)
                    ->style(CollectionStyle::List)
                    ->rows([])
                    ->finish()];
            }

            return $this->empty->parts();
        }

        $parts = $this->table->parts();

        if ($this->paging instanceof ListPaging) {
            $parts = [
                ...$parts,
                ...$this->paging->parts(),
            ];
        }

        return $parts;
    }

    /**
     * @return list<Component>
     */
    private function readerParts(): array
    {
        if ($this->reader !== [] || $this->table->rows === []) {
            return $this->reader;
        }

        return [LayoutNotice::build()
            ->key('nothing-selected')
            ->style(NoticeStyle::Empty)
            ->title('Nothing selected')
            ->finish()];
    }
}
