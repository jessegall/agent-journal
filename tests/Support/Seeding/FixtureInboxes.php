<?php

declare(strict_types=1);

namespace Tests\Support\Seeding;

use App\Actors\ActorReference;
use App\Actors\PersonalInboxProvisioner;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Models\Inbox;
use App\Messages\Contracts\MessageSender;
use App\Messages\Enums\MessagePurpose;
use App\Messages\Models\Message;
use Illuminate\Contracts\Foundation\Application;

/**
 * The inboxes a test arranges, stored as the journal stores them: an actor's personal inbox, an inbox two actors
 * share and a message under an inbox's next number.
 */
final readonly class FixtureInboxes
{
    private const string TRUSTED_ENTRY = 'inbox fixture';

    public function __construct(private Application $app) {}

    /**
     * The actor's own inbox, made and joined the first time it is asked for.
     */
    public function personal(ActorReference $actor): Inbox
    {
        return Inbox::findNamed(Inbox::resolvePersonalName($actor))->getOrCall(function () use ($actor): Inbox {
            $this->app->make(PersonalInboxProvisioner::class)->provision($actor, 'Own');

            return Inbox::findPersonalOf($actor);
        });
    }

    /**
     * The inbox the two actors share, both attached, opened through Core's one open command, with the personal inbox
     * of each made too.
     */
    public function shared(ActorReference $first, ActorReference $second): Inbox
    {
        $this->personal($first);
        $this->personal($second);
        $inboxId = $this->app->make(JournalCommands::class)->runAsJournal(
            CommandEntry::Application,
            self::TRUSTED_ENTRY,
            new OpenInboxCommand([$first, $second], 'Shared'),
        );

        return Inbox::query()->findOrFail($inboxId);
    }

    /**
     * A message the sender posts to the inbox, under the inbox's next number taken under the inbox's lock.
     */
    public function postMessage(Inbox $inbox, MessageSender $sender, string $body): Message
    {
        $locked = Inbox::findLockedById($inbox->id);
        $number = $locked->takeMessageNumber();

        return Message::create($locked, $number, ActorReference::of($sender), $body, null, MessagePurpose::Message);
    }
}
