<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\RecordMissing;
use Closure;
use Domain\Core\Agents\Data\SendMessagesData;
use Domain\Core\Agents\Dto\LeftOutAgent;
use Domain\Core\Agents\Dto\SentMessage;
use Domain\Core\Agents\Dto\SentMessages;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Sends one message to several agents, each in the inbox it shares with the acting actor. Each is a message of its own,
 * so one that is refused stops none of the others.
 */
final readonly class BulkMessageSender
{
    /**
     * The most agents one call wakes.
     */
    public const int RECIPIENTS_LIMIT = 20;

    public function __construct(
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private RecordTypeRegistry $types,
        private WorkingSubagentReader $subagents,
    ) {}

    /**
     * Sends the message to the agents it names, or to the subagents of the sender that are at work; refused when it
     * names both or neither, or more agents than one call may wake.
     */
    public function send(SendMessagesData $message): SentMessages
    {
        $isForNamed = $message->to !== [];

        if ($isForNamed === $message->subagents) {
            throw AgentRefused::recipientsUnclear();
        }

        if ($isForNamed) {
            return $this->sendToNamed($message);
        }

        return $this->sendToSubagents($message);
    }

    /**
     * Sends the message to each agent it names, once.
     */
    private function sendToNamed(SendMessagesData $message): SentMessages
    {
        $names = array_values(array_unique($message->to));

        self::assertFew(count($names));

        return SentMessages::of(array_map(
            fn (string $name): SentMessage|LeftOutAgent => $this->attempt(
                $name,
                fn (): Agent => $this->agentNamed($name),
                $message,
            ),
            $names,
        ));
    }

    /**
     * Sends the message to each subagent of the sender that is at work, and names those whose work ended lately.
     */
    private function sendToSubagents(SendMessagesData $message): SentMessages
    {
        $sender = Agent::query()->forActorId($this->current->actor()->actorId())->option()
            ->getOrThrow(AgentRefused::withoutSubagents());

        $atWork = $this->subagents->atWorkFor($sender);

        self::assertFew($atWork->count());

        $outcomes = $atWork->map(fn (Agent $agent): SentMessage|LeftOutAgent => $this->attempt(
            $agent->name,
            static fn (): Agent => $agent,
            $message,
        ));

        $over = $this->subagents->recentlyDoneFor($sender, $atWork)->map(
            static fn (Agent $agent): LeftOutAgent => new LeftOutAgent($agent->name, __('agents.bulk_message.over')),
        );

        return SentMessages::of([...$outcomes, ...$over]);
    }

    /**
     * Sends the message to the one agent, or gives why it did not get it.
     *
     * @param  string  $name  how the sender knows the agent
     * @param  Closure(): Agent  $findAgent
     * @param  SendMessagesData  $message
     * @return SentMessage|LeftOutAgent
     */
    private function attempt(string $name, Closure $findAgent, SendMessagesData $message): SentMessage|LeftOutAgent
    {
        try {
            $agent = $findAgent();

            $header = $this->inboxes->send($agent->id, $message->body, copy: new Some($message->copyFor($agent)));
        } catch (DomainRefusal $refusal) {
            return new LeftOutAgent($name, $refusal->messageForAgent());
        }

        return new SentMessage($agent->name, $header->inboxId, $header->number);
    }

    /**
     * The agent the sender named; refused when there is none, or when it was dismissed.
     */
    private function agentNamed(string $name): Agent
    {
        $agent = Agent::offeredQuery()->whereKey($this->types->idOf(Agent::class, $name))->option()
            ->getOrThrow(RecordMissing::of(Agent::class));

        if ($agent->is_dismissed) {
            throw AgentRefused::messageToDismissed();
        }

        return $agent;
    }

    /**
     * Refuses more agents than one call may wake.
     */
    private static function assertFew(int $recipients): void
    {
        if ($recipients > self::RECIPIENTS_LIMIT) {
            throw AgentRefused::tooManyRecipients($recipients, self::RECIPIENTS_LIMIT);
        }
    }
}
