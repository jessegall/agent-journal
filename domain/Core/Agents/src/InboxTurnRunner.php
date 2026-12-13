<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\SessionSettings;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use PhpOption\Option;

/**
 * Runs an agent's turn in an inbox and writes the reply the turn ends with there.
 */
final readonly class InboxTurnRunner
{
    public function __construct(
        private SessionRunner $sessions,
        private ActorResolver $actors,
        private UploadMountResolver $uploads,
        private WorkingFolderReader $folders,
        private CommandBus $commands,
    ) {}

    /**
     * Runs the turn on the prompt. A turn that ends without a reply, such as one that failed, writes nothing.
     *
     * @param  Option<string>  $repliedMessageId  the message the reply is to; none for a message on its own
     */
    public function run(string $actorId, string $inboxId, string $prompt, Option $repliedMessageId): void
    {
        $actor = $this->actors->actorOf($actorId);
        $settings = $this->settingsOf($actor, $inboxId);
        $reply = $this->sessions->request($actor, $settings, $prompt);

        foreach ($reply as $text) {
            $data = CreateMessageData::from(['body' => $text]);

            $this->commands->dispatch(new CreateMessageCommand($inboxId, $data, $repliedMessageId));
        }
    }

    /**
     * How the agent runs its turn in the inbox: in the folder it works in, with that folder and its uploads mounted.
     */
    private function settingsOf(Actor $actor, string $inboxId): SessionSettings
    {
        $agent = Agent::query()->ofActorIds([$actor->getKey()])->firstOrFail();
        $folder = $this->folders->folderOf($actor);

        return $agent->sessionSettingsFor($inboxId, $folder->path, [
            ...$this->uploads->mountsFor($actor),
            ...$folder->mounts,
        ]);
    }
}
