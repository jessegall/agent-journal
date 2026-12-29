<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use Domain\Chat\Data\WordsOfferData;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * A button another domain adds beside words in a chat: those typed in the message field, and those someone chose in a
 * message.
 */
interface WordsOffer
{
    /**
     * What the button needs in a chat the viewer may write in; none when it has nothing to offer there.
     *
     * @param  InboxContract  $chat  read with its members
     * @return Option<WordsOfferData>
     */
    public function offerIn(InboxContract $chat): Option;
}
