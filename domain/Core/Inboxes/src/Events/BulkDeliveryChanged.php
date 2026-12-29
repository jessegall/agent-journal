<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * One message of those sent together came further, or has to be read again: its reader read it, or it was answered.
 */
final readonly class BulkDeliveryChanged implements BusMessage
{
    /**
     * @param  string  $bulkId  the same for each of the messages
     * @param  string  $messageId  the one that changed
     */
    public function __construct(public string $bulkId, public string $messageId) {}
}
