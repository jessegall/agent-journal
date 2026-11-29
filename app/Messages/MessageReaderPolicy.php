<?php

declare(strict_types=1);

namespace App\Messages;

use App\Messages\Contracts\MessageReaderPolicy as MessageReaderPolicyContract;
use App\Messages\Enums\ReaderAction;
use App\Models\Messages\Message;
use App\Support\ActorReference;

/**
 * The reader's profile or role decides what it does with a message it read; nothing about the inbox or the message
 * itself decides it.
 */
final readonly class MessageReaderPolicy implements MessageReaderPolicyContract
{
    public function __construct(private ReaderWorkProfiles $profiles) {}

    public function actionFor(ActorReference $reader, Message $message): ReaderAction
    {
        return $this->profiles->actionFor($reader);
    }
}
