<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\SessionSettings;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
        private InboxesApi $inboxes,
    ) {}

    /**
     * How the agent runs its turn in the inbox: in the folder it works in, with that folder and its uploads mounted. None
     * when the turn cannot start now; the refusal is then written in the inbox as the agent's reply.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @return Option<SessionSettings>
     */
    public function settingsOf(string $actorId, string $inboxId): Option
    {
        $actor = $this->actors->actorOf($actorId);
        $agent = Agent::query()->ofActorIds([$actorId])->firstOrFail();

        try {
            $settings = $this->startableSettingsOf($actor, $agent, $inboxId);
        } catch (DomainRefusal $refusal) {
            $this->reply($inboxId, $refusal->getMessage(), None::create());

            return None::create();
        }

        return new Some($settings);
    }

    /**
     * Runs the turn on the prompt. A turn that ends without a reply, such as one that failed, writes nothing.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  Option<string>  $repliedMessageId  the message the reply is to; none for a message on its own
     */
    public function run(
        string $actorId,
        string $inboxId,
        SessionSettings $settings,
        string $prompt,
        Option $repliedMessageId,
    ): void {
        $actor = $this->actors->actorOf($actorId);

        foreach ($this->sessions->request($actor, $settings, $prompt) as $text) {
            $this->reply($inboxId, $text, $repliedMessageId);
        }
    }

    /**
     * How the agent runs its turn in the inbox, refused when its folder cannot be used now or its start would cut off a
     * command that still runs.
     */
    private function startableSettingsOf(Actor $actor, Agent $agent, string $inboxId): SessionSettings
    {
        $folder = $this->folders->folderOf($actor);

        $mounts = [
            ...$this->uploads->mountsFor($actor),
            ...$folder->mounts,
        ];

        $settings = $agent->sessionSettingsFor($inboxId, $folder->path, $mounts);

        $this->sessions->assertStartable($actor, $settings);

        return $settings;
    }

    /**
     * Writes the agent's reply in the inbox.
     *
     * @param  string  $inboxId
     * @param  string  $text
     * @param  Option<string>  $repliedMessageId
     */
    private function reply(string $inboxId, string $text, Option $repliedMessageId): void
    {
        $data = CreateMessageData::from(['body' => $text]);

        $this->commands->dispatch($this->inboxes->createMessageCommand($inboxId, $data, $repliedMessageId));
    }
}
