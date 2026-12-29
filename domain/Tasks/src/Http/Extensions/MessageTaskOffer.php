<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Extensions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\WordsOffer;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Tasks\Data\MessageTaskOfferData;
use Override;

/**
 * Offers to make a task of words chosen in a message.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MessageTaskOffer implements WordsOffer
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offerIn(InboxContract $chat): Option
    {
        return new Some(MessageTaskOfferData::withDialog());
    }
}
