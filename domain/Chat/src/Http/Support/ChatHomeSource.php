<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Pages\Home\Contracts\HomeUnreadSource;
use App\Deprecated\Http\Pages\Home\Data\HomeNeedData;
use App\Deprecated\Http\Pages\Home\Data\HomeUnreadData;
use App\Deprecated\Processes\Enums\Tone;
use App\Messages\Contracts\MessageParticipantSource;
use Domain\Chat\Http\Resolvers\WaitingQuestionResolver;
use Domain\Questions\Dtos\QuestionSummary;
use Domain\Questions\Models\Question;
use Spatie\LaravelData\Optional;

/**
 * Home's view of the chat: the questions agents wait on need the owner, and the unread messages show at the top.
 *
 * @deprecated
 */
final readonly class ChatHomeSource implements HomeUnreadSource
{
    private const int QUESTIONS_SHOWN_LIMIT = 3;

    public function __construct(
        private MessageParticipantSource $participants,
        private CurrentActor $actors,

    ) {}

    public function needs(): array
    {
        $waiting = WaitingQuestionResolver::newest(self::QUESTIONS_SHOWN_LIMIT)->resolve();

        return [...$waiting->map(static fn (Question $question) => $question->summary)->map($this->needOf(...))];
    }

    public function figures(): array
    {
        return [];
    }

    public function unread(): HomeUnreadData|Optional
    {
        $reader = $this->participants->reader($this->actors->actor());
        $count = $reader->unreadMessageCount();

        if ($this->hasNoUnreadChats($count)) {
            return Optional::create();
        }

        $noun = $count === 1 ? 'message' : 'messages';
        $address = route('chat.index', [], false);

        return new HomeUnreadData("{$count} unread {$noun}", $address);
    }

    private function needOf(QuestionSummary $question): HomeNeedData
    {
        $address = route('chat.show', ['chat' => $question->inboxId], false);

        return HomeNeedData::from([
            'label' => $question->firstLine,
            'line' => 'An agent waits on your answer',
            'actionLabel' => 'Answer',
            'href' => $address,
            'tone' => Tone::Note,
        ]);
    }

    private function hasNoUnreadChats(int $count): bool
    {
        return $count === 0;
    }
}
