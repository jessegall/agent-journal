<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Actors\ActorReference;
use App\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Bus\Results\DefersUntilCommit;
use App\Scripts\Contracts\ScriptAvailable;

/**
 * The target of a question answered it.
 */
#[TransactionListenerConsent]
final readonly class QuestionAnswered implements QuestionEvent, ScriptAvailable
{
    use DefersUntilCommit;

    public function __construct(public string $questionId, public string $inboxId, public ActorReference $answeredBy) {}
}
