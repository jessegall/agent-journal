<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\SessionSettings;
use Closure;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;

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
        private CommandBus $commands,
    ) {}

    /**
     * How the agent runs its turn in the inbox: in the folder it works in, with that folder and its uploads mounted.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @return SessionSettings
     *
     * @throws DomainRefusal when the agent's folder cannot be used now or its start would cut off a running command
     */
    public function settingsOf(string $actorId, string $inboxId): SessionSettings
    {
        $actor = $this->actors->actorOf($actorId);
        $agent = Agent::query()->forActorIds([$actorId])->firstOrFail();

        return $this->startableSettingsOf($actor, $agent, $inboxId);
    }

    /**
     * Writes why the turn cannot start as the agent's reply in the inbox.
     */
    public function refuse(string $inboxId, DomainRefusal $refusal): void
    {
        $this->reply($inboxId, $refusal->getMessage());
    }

    /**
     * Keeps the messages waiting for Resume, with why the turn could not start, once it gave up retrying.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  DomainRefusal  $refusal
     * @return void
     */
    public function keepWaiting(string $actorId, string $inboxId, array $messageIds, DomainRefusal $refusal): void
    {
        $observation = DeliveryObservation::from([
            'causeKey' => self::causeKeyOf($inboxId, $messageIds),
            'messageIds' => $messageIds,
            'status' => TurnDeliveryStatus::Waiting,
            'reason' => $refusal->getMessage(),
        ]);

        $this->commands->dispatch(new RecordTurnDeliveryCommand($actorId, $inboxId, $observation));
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
        $delivery = $this->deliveryOf($actorId, $inboxId, $messageIds);
        $reply = $this->sessions->request($actor, $settings, $prompt, $delivery);

        foreach ($reply as $reply) {
            $data = CreateMessageData::from(['body' => $reply->text]);

            $this->inboxes->createTurnReply($inboxId, $reply->origin, $newestId, $data);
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
     * The delivery of the messages: recorded as being handed over just before the program may take them, and as taken,
     * with the agent recorded as their reader, once it did; a turn about something else follows nothing.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return PromptDelivery
     */
    private function deliveryOf(string $actorId, string $inboxId, array $messageIds): PromptDelivery
    {
        if ($messageIds === []) {
            return PromptDelivery::unfollowed();
        }

        $sendingObservation = $this->observationOf($inboxId, $messageIds, TurnDeliveryStatus::Sending);
        $acceptedObservation = $this->observationOf($inboxId, $messageIds, TurnDeliveryStatus::Accepted);
        $reading = $this->readingOf($inboxId, $messageIds);

        return new PromptDelivery(
            function () use ($actorId, $inboxId, $sendingObservation): void {
                $this->commands->dispatch(new RecordTurnDeliveryCommand($actorId, $inboxId, $sendingObservation));
            },
            function () use ($actorId, $inboxId, $acceptedObservation, $reading): void {
                $this->commands->dispatch(new RecordTurnDeliveryCommand($actorId, $inboxId, $acceptedObservation));

                $reading();
            },
        );
    }

    /**
     * What the turn observed of the delivery of the messages.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  TurnDeliveryStatus  $status
     * @return DeliveryObservation
     */
    private static function observationOf(
        string $inboxId,
        array $messageIds,
        TurnDeliveryStatus $status,
    ): DeliveryObservation {
        return DeliveryObservation::from([
            'causeKey' => self::causeKeyOf($inboxId, $messageIds),
            'messageIds' => $messageIds,
            'status' => $status,
        ]);
    }

    /**
     * The key of a batch of messages: the inbox and the newest message it holds.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return string
     */
    private static function causeKeyOf(string $inboxId, array $messageIds): string
    {
        $newestId = (string) array_last($messageIds);

        return "inbox:{$inboxId}:{$newestId}";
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
    private function reply(string $inboxId, string $text, Option $repliedMessageId = new None()): void
    {
        $data = CreateMessageData::from(['body' => $text]);

        $this->inboxes->createReply($inboxId, $repliedMessageId, $data);
    }
}
