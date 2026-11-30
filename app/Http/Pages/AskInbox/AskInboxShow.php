<?php

declare(strict_types=1);

namespace App\Http\Pages\AskInbox;

use App\Asks\Data\AskCard;
use App\Asks\Data\AskDetail;
use App\Asks\Data\AskInbox;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Collection\LayoutRowData;

/**
 * One ask opened from a notification, read inside the asks list: what it asks, where it stands, who holds it, the
 * version an answer must name, and its reply. Opening it answers nothing.
 */
final readonly class AskInboxShow extends AskInboxPage
{
    public function __construct(private AskInboxIndex $index) {}

    public function of(AskInbox $inbox, AskDetail $ask): DeclaredLayoutData
    {
        $card = $ask->card;

        $reader = DetailPage::build()->title('Ask')->finish()
            ->above(LayoutPartData::build()->asText()->key('type')->value($card->type)->style('muted')->finish())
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
                LayoutPartData::build()->asText()->key('body')->value($card->body)->style('paragraph')->finish(),
                ...$this->replyOf($card),
            );

        return $this->index->of($inbox, $card->id, [$reader->part()]);
    }

    /**
     * The reply under its heading, kept with its line breaks; nothing while the ask has none.
     *
     * @return list<LayoutPartData>
     */
    private function replyOf(AskCard $card): array
    {
        if ($card->reply === null) {
            return [];
        }

        return [
            LayoutPartData::build()->asText()->key('reply-heading')->value('Reply')->style('heading')->finish(),
            LayoutPartData::build()->asText()->key('reply')->value($card->reply)->style('paragraph')->finish(),
        ];
    }
}
