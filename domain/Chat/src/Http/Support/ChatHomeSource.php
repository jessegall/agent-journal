<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\Home\Contracts\HomeUnreadSource;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Http\Pages\Home\Data\HomeUnreadData;
use App\Messages\Contracts\MessageParticipantSource;
use App\Processes\Enums\Tone;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Questions\Contracts\QuestionSummaryReader;
use Domain\Questions\Dtos\QuestionSummary;
use Spatie\LaravelData\Optional;

/**
 * Home's view of the chat: the questions agents wait on need the owner, and the unread messages show at the top.
 */
final readonly class ChatHomeSource implements HomeUnreadSource
{
    private const int QUESTIONS_SHOWN_LIMIT = 3;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private MessageResolver $message,

        // ----------[ Dependencies ]----------

        private QuestionSummaryReader $questions,
        private MessageParticipantSource $participants,
        private CurrentActor $actors,

    ) {}

    public function needs(): array
    {
        $waiting = $this->questions->unanswered(self::QUESTIONS_SHOWN_LIMIT);

        return array_map($this->needOf(...), $waiting);
    }

    public function figures(): array
    {
        return [];
    }

    public function unread(): HomeUnreadData|Optional
    {
        $reader = $this->participants->reader($this->actors->actor());
        $count = $this->message->unreadCountFor($reader)->resolve();

        if ($count === 0) {
            return Optional::create();
        }

        $noun = $count === 1 ? 'message' : 'messages';
        $address = route('chat.index', [], false);

        return new HomeUnreadData("{$count} unread {$noun}", $address);
    }

    private function needOf(QuestionSummary $question): HomeNeedData
    {
        $address = route('chat.show', ['chat' => $question->inboxId], false);

        return new HomeNeedData($question->firstLine, 'An agent waits on your answer', 'Answer', $address, Tone::Note);
    }
}
