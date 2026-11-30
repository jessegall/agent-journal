<?php

declare(strict_types=1);

namespace App\Http\Components\Detail;

use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Heading\HeadedPage;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Publication\PublicationTab;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Web\Creation\Buildable;

/**
 * The shared recipe of a record's reader: a metadata line, the title, an abstract, its actions, its facts with their
 * links, parts on every tab, and its tabs, of which only the chosen one is read. A removed record is a notice with Back
 * to its list.
 */
final readonly class DetailPage
{
    /** @use Buildable<DetailPageFields> */
    use Buildable;

    protected const string FIELDS = DetailPageFields::class;

    /**
     * @param  list<Component>  $metadata
     * @param  list<Component>  $actions
     * @param  list<LayoutRowData>  $facts
     * @param  list<Component>  $standing
     * @param  list<PublicationTab>  $tabs
     */
    public function __construct(
        public string $title,
        public array $metadata = [],
        public string|null $abstract = null,
        public array $actions = [],
        public array $facts = [],
        public array $standing = [],
        public array $tabs = [],
        public Component|null $mark = null,
    ) {}

    /**
     * The line above the title, such as the link to the plan a task belongs to.
     */
    public function above(Component ...$metadata): self
    {
        return clone ($this, ['metadata' => array_values($metadata)]);
    }

    /**
     * The record's own mark beside its title and summary, such as a service's logo.
     */
    public function markedBy(Component $mark): self
    {
        return clone ($this, ['mark' => $mark]);
    }

    public function summarising(string $abstract): self
    {
        return clone ($this, ['abstract' => $abstract]);
    }

    /**
     * The actions beside the title: action and menu parts.
     */
    public function withActions(Component ...$actions): self
    {
        return clone ($this, ['actions' => array_values($actions)]);
    }

    /**
     * The facts of the record, each a label and a value that may be pieces with their own links.
     */
    public function withFacts(LayoutRowData ...$facts): self
    {
        return clone ($this, ['facts' => array_values($facts)]);
    }

    /**
     * Parts shown under the facts on every tab, such as native parts with their serializable props.
     */
    public function withStanding(Component ...$parts): self
    {
        return clone ($this, ['standing' => array_values($parts)]);
    }

    public function withTabs(PublicationTab ...$tabs): self
    {
        return clone ($this, ['tabs' => array_values($tabs)]);
    }

    /**
     * The page as a layout, showing the tab the window's query chose, or the first when it chose none it has.
     */
    public function layout(string $chosen = ''): LayoutTree
    {
        return LayoutTree::build()->root($this->part($chosen))->finish();
    }

    /**
     * The page standing alone: its title and actions in the head bar, the rest in a padded body under it.
     */
    public function headed(string $chosen = ''): LayoutTree
    {
        $isInBar = fn (Component $part) => in_array($part->key, ['title', 'actions'], true);
        $head = $this->head();
        $lead = array_filter($head, fn (Component $part) => ! $isInBar($part));

        return HeadedPage::of(
            'detail',
            array_values(array_filter($head, $isInBar)),
            LayoutBox::build()
                ->key('body')
                ->style(BoxStyle::PageBody)
                ->children(...[...$lead, ...$this->body($chosen)])
                ->finish(),
        );
    }

    /**
     * The page as one part, to stand in the reader of a split beside its list.
     */
    public function part(string $chosen = ''): Component
    {
        return LayoutBox::build()
            ->key('detail')
            ->style(BoxStyle::Reader)
            ->children(...[...$this->head(), ...$this->body($chosen)])
            ->finish();
    }

    /**
     * The notice of a record that was removed, with Back to the list that owned it.
     */
    public static function removed(string $noun, LayoutBackData $back): LayoutTree
    {
        return LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('removed')
                    ->style(BoxStyle::Stack)
                    ->children(
                        LayoutNotice::build()
                            ->key('removed')
                            ->style(NoticeStyle::Empty)
                            ->title("This {$noun} was removed.")
                            ->finish(),
                        LayoutAction::build()
                            ->key('back')
                            ->label($back->label)
                            ->action(LayoutActionData::build()->href($back->href)->finish())
                            ->finish(),
                    )
                    ->finish(),
            )
            ->finish();
    }

    /**
     * @return list<Component>
     */
    private function head(): array
    {
        $parts = [LayoutText::build()
            ->key('title')
            ->text($this->title)
            ->style(TextStyle::Heading)
            ->finish()];

        if ($this->mark instanceof Component) {
            $parts[] = LayoutBox::build()->key('mark')->style(BoxStyle::Row)->children($this->mark)->finish();
        }

        if ($this->metadata !== []) {
            $parts[] = LayoutBox::build()
                ->key('metadata')
                ->style(BoxStyle::Row)
                ->children(...$this->metadata)
                ->finish();
        }

        if ($this->abstract !== null) {
            $parts[] = LayoutText::build()
                ->key('abstract')
                ->text($this->abstract)
                ->style(TextStyle::Muted)
                ->finish();
        }

        if ($this->actions !== []) {
            $parts[] = LayoutBox::build()
                ->key('actions')
                ->style(BoxStyle::Row)
                ->children(...$this->actions)
                ->finish();
        }

        return $parts;
    }

    /**
     * @return list<Component>
     */
    private function body(string $chosen): array
    {
        $parts = [];

        if ($this->facts !== []) {
            $parts[] = LayoutCollection::build()
                ->key('facts')
                ->style(CollectionStyle::Facts)
                ->rows($this->facts)
                ->finish();
        }

        $parts = [
            ...$parts,
            ...$this->standing,
        ];

        if ($this->tabs !== []) {
            $parts[] = PublicationTab::setOf($this->tabs, $chosen);
        }

        return $parts;
    }
}
