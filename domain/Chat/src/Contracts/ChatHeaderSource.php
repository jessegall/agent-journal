<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * A button another domain adds to the header of a chat, which leads to a page of that domain about the chat.
 */
interface ChatHeaderSource
{
    /**
     * The button with its icon and address; none when the domain has nothing to show for the chat.
     *
     * @param  InboxContract  $chat
     * @return Option<PageActionData>
     */
    public function actionIn(InboxContract $chat): Option;
}
