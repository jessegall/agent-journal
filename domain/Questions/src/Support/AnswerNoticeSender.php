<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\AgentNoticeSender;
use App\Agents\Data\AgentText;
use App\Support\Time\Contracts\ServerClock;
use Domain\Questions\Models\QuestionAnswerNotice;

/**
 * Hands a notice of an answer to its agent's running session as the journal hands any notice to an agent, and marks it
 * delivered once a session took it; a retry is sent under the same key.
 */
final readonly class AnswerNoticeSender
{
    public function __construct(
        private AgentNoticeSender $agents,
        private AgentTextRenderer $texts,
        private ServerClock $clock,
    ) {}

    public function deliver(QuestionAnswerNotice $notice): void
    {
        $text = $this->texts->render(AgentText::of('core.questions.answered', ['question' => $notice->question_id]));

        if ($this->agents->notify($notice->recipient_id, $text, $notice->delivery_key)) {
            $notice->markDelivered($this->clock->now());
        }
    }
}
