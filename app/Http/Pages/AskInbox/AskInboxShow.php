<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Asks\Data\AskCard;
use App\Asks\Data\AskDetail;
use App\Asks\Data\AskInbox;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;

/**
 * One ask opened from a notification, read inside the asks list: what it asks, where it stands, who holds it, the
 * version an answer must name, and its reply. Opening it answers nothing.
 */
final readonly class AskInboxShow extends AskInboxPage
{
    public function __construct(private AskInboxIndex $index) {}

    public function of(AskInbox $inbox, AskDetail $ask): LayoutTree
    {
        $card = $ask->card;

        $reader = DetailPage::build()->title('Ask')->finish()
            ->above(LayoutText::build()->key('type')->text($card->type)->style(TextStyle::Muted)->finish())
            ->withFacts(
                LayoutRowData::build()->key('state')->label('State')->value($ask->resultLabel)->finish(),
                LayoutRowData::build()
                    ->key('holder')
                    ->label('Held by')
                    ->value($card->holderId === null ? 'Nobody' : "{$card->holderType} {$card->holderId}")
                    ->finish(),
                LayoutRowData::build()->key('version')->label('Version')->value((string) $ask->version)->finish(),
            )
            ->withStanding(
                LayoutText::build()->key('body')->text($card->body)->style(TextStyle::Paragraph)->finish(),
                ...$this->replyOf($card),
            );

        return $this->index->of($inbox, $card->id, [$reader->part()]);
    }

    /**
     * The reply under its heading, kept with its line breaks; nothing while the ask has none.
     *
     * @return list<Component>
     */
    private function replyOf(AskCard $card): array
    {
        if ($card->reply === null) {
            return [];
        }

        return [
            LayoutText::build()->key('reply-heading')->text('Reply')->style(TextStyle::Heading)->finish(),
            LayoutText::build()->key('reply')->text($card->reply)->style(TextStyle::Paragraph)->finish(),
        ];
    }
}
