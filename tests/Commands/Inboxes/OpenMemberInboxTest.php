<?php

declare(strict_types=1);

namespace Tests\Commands\Inboxes;

use App\Actors\ActorReference;
use App\Inboxes\Commands\OpenMemberInbox\OpenMemberInboxCommand;
use App\Resolvers\Inboxes\InboxResolver;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * Members reach one inbox together: the first opening makes it under the title with each of them in it, and opening
 * it again for the same members, in any order, finds the same inbox.
 */
#[TestsCommand(OpenMemberInboxCommand::class)]
final class OpenMemberInboxTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    public function test_the_same_members_reach_the_same_inbox(): void
    {
        $this->journal->owner()->idleAgent('Writer')->idleAgent('Reader');
        $writer = ActorReference::of($this->journal->agentCalled('Writer'));
        $reader = ActorReference::of($this->journal->agentCalled('Reader'));

        $first = $this->journal->asSystem(new OpenMemberInboxCommand([$writer, $reader], 'Pair'))->get();
        $again = $this->journal->asSystem(new OpenMemberInboxCommand([$reader, $writer]))->get();

        $inbox = InboxResolver::one($first->id)->resolve();
        $this->assertSame($first->id, $again->id);
        $this->assertSame('Pair', $inbox->label);
        $this->assertTrue($inbox->hasActiveMember($writer) && $inbox->hasActiveMember($reader));
    }
}
