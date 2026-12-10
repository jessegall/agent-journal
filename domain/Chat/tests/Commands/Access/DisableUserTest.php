<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands\Access;

use App\Deprecated\Access\Commands\DisableUser\DisableUserCommand;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * The owner disables a user's account, and with chats on, every chat the user was in ends for them.
 */
#[TestsCommand(DisableUserCommand::class)]
final class DisableUserTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Inboxes open with repeatable read, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_a_disabled_user_leaves_every_inbox(): void
    {
        $this->journal->owner()->user('Guest')->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Guest');
        $guest = $this->journal->userCalled('Guest');

        $chat = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatOf('Owner', 'Guest');

        $this->journal->run(new DisableUserCommand($guest->email));

        $this->assertNotNull($guest->refresh()->disabled_at);
        $this->assertFalse(InboxResolver::one($chat->id)->resolve()->hasActiveMember(ActorReference::of($guest)));
    }
}
