<?php

declare(strict_types=1);

namespace Domain\Agents\Jobs;

use App\Engine\Sessions\Sessions;
use App\Engine\Sessions\SessionSettings;
use Domain\Agents\AgentsStore;
use Domain\Agents\Models\Agent;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\InboxesStore;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends a message to the agent's program and writes its answer to the inbox as the agent. A turn that does not
 * complete writes no answer.
 */
final readonly class AnswerMessage implements ShouldQueue
{
    /**
     * The folder the agent works in inside its container: the agent image's scratch folder.
     */
    private const string WORKING_FOLDER = '/projects/scratch';

    public function __construct(public string $agentId, public string $inboxId, public string $messageId) {}

    /**
     * Answers the message in a new session of the agent.
     */
    public function handle(AgentsStore $agents, InboxesStore $inboxes, Sessions $sessions): void
    {
        $agent = $agents->findOrFail($this->agentId);
        $message = $inboxes->messageOf($this->inboxId, $this->messageId);
        $settings = $this->settingsFor($agent);
        $answer = $sessions->ask($agent->actor(), $settings, $message->body);

        if (! $answer->isCompleted) {
            return;
        }

        $reply = new CreateMessageData($answer->text, answersMessageId: $this->messageId);
        $inboxes->createMessage($agent->actor(), $this->inboxId, $reply);
    }

    /**
     * How the agent runs its turn: its driver, account and model, in the scratch folder, for this inbox.
     */
    private function settingsFor(Agent $agent): SessionSettings
    {
        $subject = "inbox:{$this->inboxId}";

        return new SessionSettings(
            $agent->driver,
            $agent->account_id,
            $agent->model,
            self::WORKING_FOLDER,
            $subject,
        );
    }
}
