<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\AddRunSubject\AddRunSubjectCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\States\Attributes\State;
use App\Engine\Triggers\Events\WordsShown;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Messages\ShownWordsReader;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Domain\Core\Agents\Support\ReceivedWork;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Generator;
use Override;

/**
 * Gives a working agent, at its next tool, the messages written to it in another inbox than the one of its turn. It has
 * read those of a user then, and answers them in this turn; those of an agent still get a turn of their own.
 */
#[State(Actor::class, 'agents.elsewhere_messages', uniqueBy: new Some(['inboxId']))]
final class ElsewhereMessagesState extends NewMessagesState
{
    public function __construct(
        private readonly ReplyTriggerResolver $triggers,
        private readonly DriverRunStore $runs,
        private readonly ReceivedWork $work,
        InboxesApi $inboxes,
        MessageTextWriter $writer,
        ActorResolver $actors,
        ShownWordsReader $shownWords,
        OutsideHoldReader $holds,
    ) {
        parent::__construct($inboxes, $writer, $actors, $shownWords, $holds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function toolHeading(): string
    {
        return __('agents.prompts.message_elsewhere');
    }

    /**
     * Lets go of the messages the agent was given, has its turn count for their chat and for what their writers
     * worked for too, and records that it read those of a user.
     *
     * @param  array<string, int>  $versions
     * @return Generator<mixed, AddRunSubjectCommand|ReadShownMessagesCommand|WordsShown>
     */
    #[Override]
    protected function handOver(array $versions): Generator
    {
        $this->numbers = array_diff_key($this->numbers, $versions);

        foreach ($this->runs->findFirst(DriverRunFilters::byActors($this->actorId)->open()) as $run) {
            foreach ($this->work->subjectsOf($this->inboxId, array_keys($versions)) as $subject) {
                yield new AddRunSubjectCommand($run->id, $subject);
            }
        }

        foreach ($this->shown($versions) as $shown) {
            yield $shown;
        }

        $filters = MessageFilters::inInbox($this->inboxId)->only(array_keys($versions));
        $ofUsers = $this->inboxes->findMessages($filters, new MessageHeaders())->filter($this->isOfUser(...));
        $read = array_intersect_key($versions, $ofUsers->all());

        if ($read !== []) {
            yield from $this->read($read);
        }
    }

    /**
     * Whether a user wrote the message.
     */
    private function isOfUser(MessageHeader $message): bool
    {
        return $this->triggers->isUser($message->actorId);
    }
}
