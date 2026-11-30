<?php

declare(strict_types=1);

namespace App\Http\Components\List;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Web\Creation\Buildable;

/**
 * What a list shows when it holds no row: an empty state with the action that starts a record or clears the filter. A
 * list that holds nothing yet fills the page with its subject's icon, title, one sentence on what the subject is for
 * and the action that makes the first one.
 */
final readonly class EmptyListState
{
    /** @use Buildable<EmptyListStateFields> */
    use Buildable;

    protected const string FIELDS = EmptyListStateFields::class;

    /**
     * @param  list<Component>  $actions
     */
    public function __construct(
        public string $title,
        public string|null $detail,
        public array $actions,
        public bool $fillsPage = false,
        public string $icon = 'info',
    ) {}

    /**
     * The empty state that stands in place of the list and its reader.
     */
    public function page(): LayoutBox
    {
        return LayoutBox::build()
            ->key('empty-page')
            ->style(BoxStyle::PageEmpty)
            ->children(
                LayoutText::build()->key('icon')->text($this->icon)->style(TextStyle::Icon)->finish(),
                LayoutNotice::build()
                    ->key('empty')
                    ->style(NoticeStyle::First)
                    ->title($this->title)
                    ->detail($this->detail)
                    ->finish(),
                ...$this->actions,
            )
            ->finish();
    }

    /**
     * @return list<Component>
     */
    public function parts(): array
    {
        $notice = LayoutNotice::build()
            ->key('empty')
            ->style(NoticeStyle::Empty)
            ->title($this->title)
            ->detail($this->detail)
            ->finish();

        if ($this->actions === []) {
            return [$notice];
        }

        return [
            $notice,
            LayoutBox::build()
                ->key('empty-actions')
                ->style(BoxStyle::Row)
                ->children(...$this->actions)
                ->finish(),
        ];
    }
}
