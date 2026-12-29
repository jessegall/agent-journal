<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\RecordMissing;
use Closure;
use Domain\Core\Agents\Data\SendMessagesData;
use Domain\Core\Agents\Dto\BulkMessageOutcome;
use Domain\Core\Agents\Dto\LeftOutAgent;
use Domain\Core\Agents\Dto\SentMessage;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\MessageGuarding;

/**
 * Sends one message to several agents, each in the inbox it shares with the acting actor. Each is a message of its own,
 * so one that is refused stops none of the others.
 */
final readonly class BulkMessageSender
{
    /**
     * The most agents one call sends to.
     */
    public const int RECIPIENTS_LIMIT = 20;

    public function __construct(
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private RecordTypeRegistry $types,
        private BusyAgentReader $children,
    ) {}

    /**
     * Sends the message to the agents it names, or to the child agents of the sender that are at work; refused when it
     * names both or neither, or more agents than one call may send to.
     */
    public function send(SendMessagesData $message): BulkMessageOutcome
    {
        $isForNamed = $message->to !== [];

        if ($isForNamed === $message->includesChildren) {
            throw AgentRefused::recipientsUnclear();
        }

        if ($isForNamed) {
            return $this->sendToNamed($message);
        }

        return $this->sendToChildren($message);
    }

    /**
     * Sends the message to each agent it names, once.
     */
    private function sendToNamed(SendMessagesData $message): BulkMessageOutcome
    {
        $names = array_values(array_unique($message->to));

        self::assertFew(count($names));

        $recipients = [];

        foreach ($names as $name) {
            try {
                $recipients[$name] = $this->types->idOf(Agent::class, $name);
            } catch (DomainRefusal $refusal) {
                $recipients[$name] = $refusal;
            }
        }

        $bulkId = $this->bulkIdFor($message, count($names));
        $ids = array_filter($recipients, is_string(...));
        $agents = Agent::offeredQuery()->whereKey($ids)->limit(count($names))->get()->keyBy('id');
        $outcomes = [];

        foreach ($names as $name) {
            $recipient = $recipients[$name];

            if ($recipient instanceof DomainRefusal) {
                $outcomes[] = new LeftOutAgent($name, $recipient->messageForAgent());

                continue;
            }

            $found = Option::fromValue($agents->get($recipient));

            $outcomes[] = $this->attempt($name, static fn (): Agent => self::namedAgent($found), $message, $bulkId);
        }

        return BulkMessageOutcome::of($outcomes);
    }

    /**
     * Sends the message to each child agent of the sender that is at work, and names those whose work ended lately.
     */
    private function sendToChildren(SendMessagesData $message): BulkMessageOutcome
    {
        $sender = Agent::query()->forActorId($this->current->actor()->actorId())->option()
            ->getOrThrow(AgentRefused::withoutChildren());

        $atWork = $this->children->atWorkFor($sender->id);

        self::assertFew($atWork->count());

        $bulkId = $this->bulkIdFor($message, $atWork->count());

        $outcomes = [];

        foreach ($atWork as $agent) {
            $outcomes[] = $this->attempt($agent->name, static fn (): Agent => $agent, $message, $bulkId);
        }

        foreach ($this->children->recentlyDoneFor($sender->id, $atWork) as $agent) {
            $outcomes[] = new LeftOutAgent($agent->name, __('agents.bulk_message.over'));
        }

        return BulkMessageOutcome::of($outcomes);
    }

    /**
     * Sends the message to the one agent, or gives why it did not get it.
     *
     * @param  string  $name  how the sender knows the agent
     * @param  Closure(): Agent  $findAgent
     * @param  SendMessagesData  $message
     * @param  Option<string>  $bulkId
     * @return SentMessage|LeftOutAgent
     */
    private function attempt(
        string $name,
        Closure $findAgent,
        SendMessagesData $message,
        Option $bulkId = new None(),
    ): SentMessage|LeftOutAgent {
        try {
            $agent = $findAgent();

            $header = $this->inboxes->send(
                $agent,
                $message->body,
                key: $message->keyFor($agent->id),
                requestsAnswer: new Some($message->requestsAnswer),
                bulkId: $bulkId,
                guarding: new Some(MessageGuarding::Answered),
            );
        } catch (DomainRefusal $refusal) {
            return new LeftOutAgent($name, $refusal->messageForAgent());
        }

        return new SentMessage($agent->name, $header->inboxId, $header->number);
    }

    /**
     * What the messages to the agents have in common; none for a message to one agent, which shows as any other.
     *
     * @param  SendMessagesData  $message
     * @param  int  $recipients
     * @return Option<string>
     */
    private function bulkIdFor(SendMessagesData $message, int $recipients): Option
    {
        return Option::when($recipients > 1, fn (): string => $message->bulkIdOf($this->current->actor()->actorId()));
    }

    /**
     * The agent the sender named; refused when there is none, or when it was dismissed.
     *
     * @param  Option<Agent>  $found
     * @return Agent
     */
    private static function namedAgent(Option $found = new None()): Agent
    {
        $agent = $found->getOrThrow(RecordMissing::of(Agent::class));

        if ($agent->is_dismissed) {
            throw AgentRefused::messageToDismissed();
        }

        return $agent;
    }

    /**
     * Refuses more agents than one call may send to.
     */
    private static function assertFew(int $recipients): void
    {
        if ($recipients > self::RECIPIENTS_LIMIT) {
            throw AgentRefused::tooManyRecipients($recipients, self::RECIPIENTS_LIMIT);
        }
    }
}
