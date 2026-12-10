<?php

declare(strict_types=1);

namespace Domain\Agents\Jobs;

use App\Engine\Sessions\Sessions;
use App\Engine\Sessions\SessionSettings;
use Domain\Agents\AgentsDomain;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\InboxesDomain;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Puts a message to an agent's program and writes its answer back in the inbox, as the agent, answering the message.
 * A turn that does not complete writes no answer.
 */
final readonly class AnswerMessage implements ShouldQueue
{
    /**
     * Where an agent works inside its container until projects give it one: the agent image's scratch folder.
     */
    private const string WORKING_FOLDER = '/projects/scratch';

    public function __construct(public string $agentId, public string $inboxId, public string $messageId) {}

    /**
     * Has the agent answer the message in a session of its own.
     */
    public function handle(AgentsDomain $agents, InboxesDomain $inboxes, Sessions $sessions): void
    {
        $agent = $agents->findOrFail($this->agentId);
        $message = $inboxes->messageOf($this->inboxId, $this->messageId);
        $subject = "inbox:{$this->inboxId}";

        $settings = new SessionSettings(
            $agent->driver,
            $agent->account_id,
            $agent->model,
            self::WORKING_FOLDER,
            $subject,
        );

        $answer = $sessions->ask($agent->actor(), $settings, $message->body);

        if (! $answer->isCompleted) {
            return;
        }

        $reply = new CreateMessageData($answer->text, answersMessageId: $this->messageId);
        $inboxes->createMessage($agent->actor(), $this->inboxId, $reply);
    }
}
