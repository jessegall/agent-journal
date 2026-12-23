<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Actors\JournalActor;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

#[Tests(ReplyTriggerResolver::class)]
final class ReplyTriggerResolverTest extends EngineTestCase
{
    use SeedsAccounts;

    #[TimeLimit(seconds: 10, reason: 'It fills 51 inboxes, one more than a page of waiting messages holds.')]
    public function test_the_first_message_of_every_inbox_is_found_also_beyond_one_page(): void
    {
        $user = $this->actor();
        $reader = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $messageIds = [];

        foreach (range(1, 51) as $ordinal) {
            $inbox = $inboxes->create("Talk {$ordinal}", $user, $reader);

            $messageIds[] = $inboxes->send($inbox->id, 'Hello')->id;
        }

        $triggers = $this->app->make(ReplyTriggerResolver::class)->triggersFor($reader);

        $this->assertEqualsCanonicalizing($messageIds, array_column($triggers, 'id'));
    }

    public function test_the_journal_is_no_user(): void
    {
        $triggers = $this->app->make(ReplyTriggerResolver::class);

        $this->assertTrue($triggers->isUser($this->newActor()->actorId()));
        $this->assertFalse($triggers->isUser(JournalActor::ID));
    }

    public function test_an_agent_and_a_user_that_were_deleted_are_no_users(): void
    {
        $triggers = $this->app->make(ReplyTriggerResolver::class);
        $agent = $this->agentOn($this->codexAccount('Agent'));
        $user = $this->newActor();
        $owner = $this->newActor();

        $owner->is_owner = true;

        $owner->save();

        $this->assertFalse($triggers->isUser($agent->actorId()));

        $this->dispatch(new DeleteAgentCommand($agent->id, new DeleteAgentData()));
        $this->asActor($owner, fn (): mixed => $this->dispatch(new DeleteUserCommand($user->id)));

        $this->assertFalse($triggers->isUser($agent->actorId()));
        $this->assertFalse($triggers->isUser($user->actorId()));
    }
}
