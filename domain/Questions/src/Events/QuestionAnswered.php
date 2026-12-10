<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Actors\ActorReference;
use App\Bus\Attributes\Listeners\TransactionListenerConsent;

/**
 * The target of a question answered it.
 *
 * @deprecated
 */
#[TransactionListenerConsent]
final readonly class QuestionAnswered implements QuestionEvent
{
    public function __construct(public string $questionId, public string $inboxId, public ActorReference $answeredBy) {}
}
