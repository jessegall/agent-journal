<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A message's words changed or it went, as opposed to its readers, reactions or the messages after it; a page that
 * shows only what messages say, such as a chat's pins, listens to these.
 */
interface MessageContentEvent extends BusMessage
{
    public string $inboxId { get; }

    public string $messageId { get; }
}
