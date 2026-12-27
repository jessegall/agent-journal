<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\LinksReceipts;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Domain\Automation\Exceptions\AutomationRefused;
use Illuminate\Validation\ValidationException;
use Override;
use RuntimeException;
use Tests\Fixtures\DockCards\Bookmark;
use Tests\Fixtures\DockCards\CreateBookmarkData;

/**
 * Writes a note beside a bookmark of the maker. The text of the note makes it fail after it was written: "refuse" for a
 * reason, "break" for none.
 */
#[ActionKey('desks.note')]
final readonly class WriteNote implements Action, LinksReceipts
{
    public function __construct(private ActorResolver $actors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function describe(): ActionDescriptionData
    {
        return ActionDescriptionData::from([
            'label' => 'Write a note',
            'doneLabel' => 'Written',
            'needsText' => true,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chatField(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertTakes(array $input): void
    {
        if (Option::fromArraysValue($input, 'text')->isEmpty()) {
            throw ValidationException::withMessages(['text' => 'A note has a text.']);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function perform(Execution $execution): OutcomeData
    {
        $text = $execution->action->input['text'];

        $recipient = $this->actors->actorOf($execution->action->recipientId);
        $data = CreateBookmarkData::from(['title' => $execution->title, 'note' => $text]);

        Bookmark::create($data, new Some($recipient));

        match ($text) {
            'refuse' => throw AutomationRefused::timePassed(),
            'break' => throw new RuntimeException('The desk broke.'),
            default => null,
        };

        return OutcomeData::completed(RecordReference::to(Bookmark::class, $execution->runId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function receiptAddress(RecordReference $receipt, RecordReference $place): Option
    {
        return new Some("/desks/{$place->id}/notes/{$receipt->id}");
    }
}
