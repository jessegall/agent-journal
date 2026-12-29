<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\MessageExtension;
use Domain\Chat\Contracts\WordsOffer;
use Domain\Chat\Data\WordsOfferData;
use Domain\Comments\Data\MessageCommentsData;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Support\CommentPanelBuilder;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Lets the words of a message be commented on: Comment beside the words someone chose, and the open comments over the
 * words they are about.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MessageCommentExtension implements MessageExtension, WordsOffer
{
    /**
     * The component that draws the button.
     */
    private const string BUTTON = 'components/chat/CommentOffer';

    public function __construct(private CommentPanelBuilder $panels) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offerIn(InboxContract $chat): Option
    {
        return new Some(WordsOfferData::from(['component' => PageComponentData::ofPage(self::class, self::BUTTON)]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extensionIn(string $inboxId): Option
    {
        $panel = $this->panels->messagePanelOf(RecordReference::to(Inbox::class, $inboxId));

        return new Some(MessageCommentsData::ofPanel($panel));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [CommentEvent::class];
    }
}
