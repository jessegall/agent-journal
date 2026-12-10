<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands\Inboxes;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Inboxes\Commands\EndActorInboxParticipation\EndActorInboxParticipationCommand;
use Domain\Chat\ChatDomain;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * An actor whose right to take part ended leaves every chat it was in, and ending it again leaves nothing more.
 */
#[TestsCommand(EndActorInboxParticipationCommand::class)]
final class EndActorInboxParticipationTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_the_actor_leaves_its_chats_once(): void
    {
        $chats = $this->journal->owner()->user('Guest')->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Guest');
        $chat = $chats->pairChatOf('Owner', 'Guest');
        $guest = ActorReference::of($this->journal->userCalled('Guest'));

        $this->journal->run(new EndActorInboxParticipationCommand($guest));
        $this->journal->run(new EndActorInboxParticipationCommand($guest));

        $this->assertFalse(InboxResolver::one($chat->id)->resolve()->hasActiveMember($guest));
        $this->assertTrue(InboxResolver::one($chat->id)->resolve()->hasActiveMember($this->journal->actorCalled('Owner')));
    }
}
