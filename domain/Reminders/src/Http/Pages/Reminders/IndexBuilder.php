<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages\Reminders;

use App\Exceptions\ActorNotAllowed;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\List\ListPaging;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;
use Domain\Reminders\Http\Pages\Reminders\Index as RemindersPageData;
use Domain\Reminders\Http\Requests\RemindersRequest;
use Domain\Reminders\Resolvers\Support\ReminderReader;
use Domain\Reminders\Values\ReminderCard;
use Illuminate\Http\Request;

/**
 * The reminders window: the caller's own reminders with their due time and status, the No reminders yet empty state
 * when there are none, and Reminders unavailable for a caller who may not read them.
 */
final readonly class IndexBuilder extends Page implements ContextPageBuilder
{
    public const string EMPTY_TITLE = 'No reminders yet';

    public const string EMPTY_DETAIL = 'A reminder brings something back to you or an agent at the time you choose.';

    public function __construct(private ReminderReader $reminders, private PageFormRequests $requests) {}

    public function build(SurfaceContext $context): RemindersPageData
    {
        $visit = $context->visit();

        return RemindersPageData::build()->shown($this->content($visit))->finish();
    }

    private function content(Request $visit): LayoutTree
    {
        $input = $this->requests->forVisit(RemindersRequest::class, $visit);

        try {
            $page = $this->reminders->own($input->pageNumber());
        } catch (ActorNotAllowed) {
            return $this->window(LayoutNotice::build()
                ->key('unavailable')
                ->style(NoticeStyle::Empty)
                ->title('Reminders unavailable')
                ->detail('You may not read reminders here.')
                ->finish());
        }

        if ($page->cards === []) {
            return $this->window(EmptyListState::build()
                ->title(self::EMPTY_TITLE)
                ->detail(self::EMPTY_DETAIL)
                ->icon('bell')
                ->fillsPage(true)
                ->finish()->page());
        }

        return $this->window(
            LayoutCollection::build()
                ->key('reminders')
                ->style(CollectionStyle::List)
                ->rows(
                    array_map(
                        fn (ReminderCard $card) => LayoutRowData::build()
                            ->key($card->id)
                            ->label($card->title)
                            ->trailing(
                                [
                                    LayoutText::build()
                                        ->asTime()
                                        ->key('due')
                                        ->text('Due')
                                        ->detail($card->dueAt->toIso8601String())
                                        ->finish(),
                                    LayoutText::build()
                                        ->asBadge()
                                        ->key('status')
                                        ->text($card->status->label())
                                        ->finish(),
                                ],
                            )
                            ->finish(),
                        $page->cards,
                    ),
                )
                ->finish(),
            ...ListPaging::build()->page($page->page)->lastPage($page->lastPage())->finish()->parts(),
        );
    }

    private function window(Component ...$parts): LayoutTree
    {
        return LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('reminders')
                    ->style(BoxStyle::Stack)
                    ->children(
                        LayoutText::build()->key('title')->text('Reminders')->style(TextStyle::Heading)->finish(),
                        ...$parts,
                    )
                    ->finish(),
            )
            ->finish();
    }
}
