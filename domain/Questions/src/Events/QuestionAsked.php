<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Support\ActorReference;

/**
 * An actor asked another actor a question in an inbox.
 */
#[TransactionListenerConsent]
final readonly class QuestionAsked implements QuestionEvent
{
    public function __construct(
        public string $questionId,
        public string $inboxId,
        public ActorReference $sender,
        public ActorReference $target,
    ) {}
}
