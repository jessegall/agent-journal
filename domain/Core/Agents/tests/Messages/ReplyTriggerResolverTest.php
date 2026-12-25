<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalActor;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Messages\OutsiderTurnLimit;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

#[Tests(ReplyTriggerResolver::class)]
#[Tests(OutsiderTurnLimit::class)]
final class ReplyTriggerResolverTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsOutsiders;

    #[TimeLimit(seconds: 10, reason: 'It fills 51 inboxes, one more than a page of waiting messages holds.')]
    public function test_the_first_message_of_every_inbox_is_found_also_beyond_one_page(): void
    {
        $user = $this->actor();
        $reader = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $messageIds = [];

        foreach (range(1, 51) as $ordinal) {
            $inbox = $this->openInbox("Talk {$ordinal}", $user, $reader);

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

    public function test_a_message_of_someone_nobody_knows_starts_no_reply(): void
    {
        $reader = $this->agentOn($this->codexAccount('Reader'));
        $stranger = $this->unknownActor('Ada');
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->sharedInbox($stranger, $this->actor(), $reader);
        $triggers = $this->app->make(ReplyTriggerResolver::class);

        $sent = $this->asActor($stranger, static fn () => $inboxes->send($inbox->id, 'Go on.'));

        $this->assertFalse($triggers->isUser($stranger->actorId()));
        $this->assertFalse($triggers->isTrigger($sent->id, $reader));
        $this->assertFalse($triggers->isTriggeredBy($stranger->actorId(), $inbox->id, $reader->actorId()));
        $this->assertSame([], $triggers->triggersFor($reader));

        $ofUser = $inboxes->send($inbox->id, 'Go on.');

        $this->assertSame([$ofUser->id], array_column($triggers->triggersFor($reader), 'id'));
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_a_message_from_another_journal_starts_a_reply_but_its_reaction_does_not(bool $isAgent): void
    {
        $reader = $this->agentOn($this->codexAccount('Reader'));
        $outsider = $this->outsider(isAgent: $isAgent);
        $inbox = $this->sharedInbox($outsider, $this->actor(), $reader);
        $triggers = $this->app->make(ReplyTriggerResolver::class);

        $sentId = $this->writeAs($outsider, $inbox->id, 'Which fields come back?');

        $this->assertTrue($triggers->isTrigger($sentId, $reader));
        $this->assertFalse($triggers->isUser($outsider->actorId()));
        $this->assertFalse($triggers->isTriggeredBy($outsider->actorId(), $inbox->id, $reader->actorId()));
    }

    public function test_the_thanks_of_an_agent_of_another_journal_start_nothing(): void
    {
        $reader = $this->agentOn($this->codexAccount('Reader'));
        $outsider = $this->outsider(isAgent: true);
        $inbox = $this->sharedInbox($outsider, $this->actor(), $reader);
        $inboxes = $this->domain(InboxesApi::class);

        $askedId = $this->asActor($outsider, fn (): string => $inboxes->send($inbox->id, 'Which fields?')->id);
        $answer = fn (): string => $inboxes->send($inbox->id, 'The id and the status.', new Some($askedId))->id;
        $answerId = $this->asActor($reader, $answer);
        $thanks = fn (): string => $inboxes->send($inbox->id, 'Thank you!', new Some($answerId))->id;

        $thanksId = $this->asActor($outsider, $thanks);

        $this->assertFalse($this->app->make(ReplyTriggerResolver::class)->isTrigger($thanksId, $reader));
    }

    public function test_messages_from_another_journal_above_the_limit_wait_for_a_user(): void
    {
        $this->dispatch(new UpdateSettingCommand(OutsiderTurnLimit::TURNS_PER_HOUR, 2));

        $reader = $this->agentOn($this->codexAccount('Reader'));
        $outsider = $this->outsider();
        $user = $this->actor();
        $inbox = $this->sharedInbox($outsider, $user, $reader);
        $triggers = $this->app->make(ReplyTriggerResolver::class);

        $firstIds = [
            $this->writeAs($outsider, $inbox->id, 'One'),
            $this->writeAs($outsider, $inbox->id, 'Two'),
        ];

        $this->assertTrue($triggers->heldFor($reader, $inbox->id)->isEmpty());

        $heldId = $this->writeAs($outsider, $inbox->id, 'Three');
        $ofUserId = $this->writeAs($user, $inbox->id, 'And mine');

        $this->assertTrue($triggers->isTrigger($firstIds[1], $reader));
        $this->assertFalse($triggers->isTrigger($heldId, $reader));
        $this->assertTrue($triggers->isTrigger($ofUserId, $reader));
        $this->assertSame($heldId, $triggers->heldFor($reader, $inbox->id)->get()->id);

        $this->travel(61)->minutes();

        $this->assertTrue($triggers->isTrigger($this->writeAs($outsider, $inbox->id, 'Later'), $reader));
    }

    /**
     * Writes in the inbox as the actor, and gives the id of the message.
     */
    private function writeAs(Actor $actor, string $inboxId, string $body): string
    {
        return $this->asActor($actor, fn (): string => $this->domain(InboxesApi::class)->send($inboxId, $body)->id);
    }
}
