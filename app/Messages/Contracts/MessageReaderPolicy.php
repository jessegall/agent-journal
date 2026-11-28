<?php

declare(strict_types=1);

namespace App\Messages\Contracts;

use App\Messages\Enums\ReaderAction;
use App\Models\Messages\Message;
use App\Support\ActorReference;

/**
 * Decides from a reader's profile or role what it does with a message it read.
 */
interface MessageReaderPolicy
{
    /**
     * The reader's authorized answer to its first read of the message.
     */
    public function actionFor(ActorReference $reader, Message $message): ReaderAction;
}
