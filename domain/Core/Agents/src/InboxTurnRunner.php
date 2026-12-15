<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\SessionSettings;
use Closure;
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
     * Runs the turn on the prompt, which holds these messages, oldest first: the agent has read exactly those once its
     * program takes the prompt, and its reply is to the newest of them. A turn that ends without a reply, such as one that
     * failed, writes nothing.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  SessionSettings  $settings
     * @param  string  $prompt
     * @param  list<string>  $messageIds  none for a turn about something else, whose reply is a message on its own
     */
    public function run(
        string $actorId,
        string $inboxId,
        SessionSettings $settings,
        string $prompt,
        array $messageIds,
    ): void {
        $actor = $this->actors->actorOf($actorId);
        $newestId = Option::fromValue(array_last($messageIds));
        $reply = $this->sessions->request($actor, $settings, $prompt, $this->readingOf($inboxId, $messageIds));

        foreach ($reply as $text) {
            $this->reply($inboxId, $text, $newestId);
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
     * The work that records the agent as the reader of the messages, done once its program took them.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return Closure(): void
     */
    private function readingOf(string $inboxId, array $messageIds): Closure
    {
        return function () use ($inboxId, $messageIds): void {
            $this->inboxes->readMessages($inboxId, $messageIds);
        };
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

        foreach ($repliedMessageId as $repliedId) {
            $this->inboxes->createReply($inboxId, $repliedId, $data);

            return;
        }

        $this->inboxes->createMessage($inboxId, $data);
    }
}
