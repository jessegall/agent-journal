<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\Contracts\DefaultInboxHolder;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\RequestKey;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Messages\Contracts\MessageSender;
use App\Messages\Enums\MessagePurpose;
use App\Messages\Models\Message;
use App\Deprecated\Resolvers\Actors\DefaultInboxHolderResolver;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use PhpOption\Option;
use Tests\Deprecated\Support\Seeding\FixtureRequest;

/**
 * The inboxes a test arranges, stored as the journal stores them: an actor's default inbox, an inbox two actors
 * share and a message under an inbox's next number.
 */
final readonly class FixtureInboxBuilder
{
    public function __construct(private Application $app, private FixtureRequest $requests) {}

    /**
     * The actor's own inbox, made and joined the first time it is asked for.
     */
    public function defaultOf(ActorReference $actor): Inbox
    {
        $holder = DefaultInboxHolderResolver::forActor($actor)->resolve();

        $this->app->make(ConnectionInterface::class)->transaction(fn () => $this->provision($holder, $actor));

        return InboxResolver::one($holder->defaultInboxId())->resolve();
    }

    /**
     * The inbox the two actors share, both attached, opened by the first through Core's one open command, with the
     * default inbox of each made too.
     */
    public function shared(ActorReference $first, ActorReference $second): Inbox
    {
        $this->defaultOf($first);
        $this->defaultOf($second);
        $command = new OpenInboxCommand([$first, $second], 'Shared');
        $inboxId = $this->requests->during(fn () => $this->select($first), fn () => $this->open($command))->id;

        return Inbox::query()->findOrFail($inboxId);
    }

    /**
     * Puts the actor in place as the one who acts, a user or an agent known by its id.
     */
    private function select(ActorReference $actor): void
    {
        if ($actor->isAgent()) {
            $this->requests->asAgentId($actor->actorId());

            return;
        }

        $this->requests->asUserId($actor->actorId());
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }

    private function open(OpenInboxCommand $command): RecordIdentity
    {
        $requestKey = (string) Str::ulid();

        return $this->app->make(RequestKey::class)->within($requestKey, fn (): mixed => $this->bus()->run($command))->get();
    }

    /**
     * A message the sender posts to the inbox, under the inbox's next number taken under the inbox's lock.
     */
    public function postMessage(Inbox $inbox, MessageSender $sender, string $body): Message
    {
        $locked = InboxResolver::one($inbox->id)->locked()->resolve();
        $number = $locked->takeMessageNumber();

        $from = ActorReference::of($sender);
        $session = AgentResolver::option($from->id)->resolve()->flatMap(self::liveSessionOf(...));
        $driverKey = $session->map(static fn (AgentSession $running) => $running->driver_key);

        return $locked->createMessage($number, $from, $body, null, MessagePurpose::Message, $driverKey);
    }

    /**
     * @return Option<AgentSession>
     */
    private static function liveSessionOf(Agent $agent): Option
    {
        return Option::fromValue($agent->liveSession);
    }

    /**
     * Gives the actor its own inbox, with it as the one member, the first time; the inbox commands read one snapshot,
     * which a test's own transaction does not allow.
     */
    private function provision(Actor&DefaultInboxHolder $holder, ActorReference $actor): void
    {
        $locked = $holder::findLockedHolder($actor->id);

        if (! $locked->hasDefaultInbox()) {
            $inbox = Inbox::create('Own');
            $inbox->createInboxMember($actor, CarbonImmutable::now());
            $inbox->createInboxMemberSet(InboxMemberGroup::of([$actor])->key());
            $locked->nameDefaultInbox($inbox->id);
        }

        $holder->rememberDefaultInbox($locked->defaultInboxId());
    }
}
