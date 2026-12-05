<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Actors\ActorReference;
use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;

/**
 * An actor asked another actor a question in an inbox.
 */
#[TransactionListenerConsent]
final readonly class QuestionRequested implements QuestionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $questionId,
        public string $inboxId,
        public ActorReference $sender,
        public ActorReference $target,
    ) {}
}
