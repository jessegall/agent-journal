<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;

/**
 * Starts a new turn for an agent whose awaited command ended: in the inbox it last worked in, its reply posted there.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1)]
final readonly class ReplyToFinishedWait implements BusMessage, ShouldQueue
{
    /**
     * The start of the subject of a turn the agent runs in an inbox.
     */
    private const string INBOX_SUBJECT_PREFIX = 'inbox:';

    public function __construct(public string $actorId, public string $notice) {}

    /**
     * Runs the agent's turn on the notice and posts its reply; does nothing when the agent never worked in an inbox.
     */
    public function handle(
        DriverRunStore $runs,
        InboxesApi $inboxes,
        SessionRunner $sessions,
        ActorResolver $actors,
        UploadMountResolver $uploads,
        TurnQueue $turns,
    ): void {
        $subject = $runs->lastSubjectOf($this->actorId, self::INBOX_SUBJECT_PREFIX);
        $inboxId = $subject->map(self::inboxIdOf(...));

        foreach ($inboxId as $id) {
            $turns->run($this->actorId, $this, fn () => $this->replyIn($id, $inboxes, $sessions, $actors, $uploads));
        }
    }

    /**
     * Runs the turn for the inbox and posts the reply once the turn completes.
     */
    private function replyIn(
        string $inboxId,
        InboxesApi $inboxes,
        SessionRunner $sessions,
        ActorResolver $actors,
        UploadMountResolver $uploads,
    ): void {
        $agent = Agent::query()->ofActorIds([$this->actorId])->firstOrFail();
        $actor = $actors->actorOf($this->actorId);
        $mounts = $uploads->mountsFor($actor);
        $settings = $agent->sessionSettingsFor($inboxId, $mounts);
        $sessionReply = $sessions->request($actor, $settings, $this->notice);

        if (! $sessionReply->isCompleted) {
            return;
        }

        $reply = CreateMessageData::from(['body' => $sessionReply->text]);
        $inboxes->createMessage($inboxId, $reply);
    }

    /**
     * The inbox id a turn's subject names.
     */
    private static function inboxIdOf(string $subject): string
    {
        $prefixLength = strlen(self::INBOX_SUBJECT_PREFIX);

        return substr($subject, $prefixLength);
    }
}
