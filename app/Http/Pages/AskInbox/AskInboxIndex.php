<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Asks\Data\AskCard;
use App\Asks\Data\AskInbox;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\List\ListPage;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\LayoutText;
use App\Web\Values\PaneExcerpt;

/**
 * The asks the reader may see: each by the start of what it asks, its type and where it stands, and the reader of the
 * chosen one beside the list.
 */
final readonly class AskInboxIndex extends AskInboxPage
{
    /**
     * @param  string  $chosen  the id of the ask to read, or '' for none
     * @param  list<Component>  $reader
     */
    public function of(AskInbox $inbox, string $chosen, array $reader): LayoutTree
    {
        return ListPage::build()
            ->title('Asks')
            ->rows($inbox->cards, fn (AskCard $card) => LayoutRowData::build()
                ->key($card->id)
                ->label(PaneExcerpt::of($card->body))
                ->detail($card->type)
                ->href(route('web.ask', ['ask' => $card->id], false))
                ->isCurrent($card->id === $chosen)
                ->trailing([LayoutText::build()
                    ->asBadge()
                    ->key('state')
                    ->text($this->statusOf($card))
                    ->tone($card->isObligation ? BadgeTone::Waiting : BadgeTone::Quiet)
                    ->finish()])
                ->finish())
            ->empty(EmptyListState::build()->title('No questions waiting.')->actions([])->finish())
            ->countingRows()
            ->withReader(
                LayoutBackData::build()->href(route('web.asks', [], false))->label('Asks')->finish(),
                ...$reader,
            )
            ->finish();
    }
}
