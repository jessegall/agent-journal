<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Messages\OutsiderTurnLimit;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OutsiderTurnLimit::class)]
final class OutsiderTurnLimitTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsOutsiders;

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
