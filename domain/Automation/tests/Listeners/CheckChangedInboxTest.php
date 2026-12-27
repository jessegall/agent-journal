<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Listeners\CheckChangedInbox;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckChangedInbox::class)]
final class CheckChangedInboxTest extends EngineTestCase
{
    use MakesAutomations;
    use UsesAutomationTools;

    public function test_an_automation_that_writes_in_another_chat_needs_you_once_its_agent_left_that_chat(): void
    {
        [$agent, , $user] = $this->workingHome();

        $chatId = $this->chatOf($user, $agent);
        $automation = $this->decided($this->writingTo($chatId, $agent), $user, true);

        $this->assertSame(AutomationStatus::On, $automation->status);

        $leaving = new RemoveInboxMemberCommand($chatId, $agent->actorId());

        $this->asActor($user, fn () => $this->dispatch($leaving));

        $this->assertSame(AutomationStatus::NeedsYou, $automation->refresh()->status);
    }

    /**
     * The automation of the agent's own chat that writes in the other one.
     */
    private function writingTo(string $chatId, Actor $agent): Automation
    {
        $creation = self::creation();

        $creation['action']['input']['to'] = $chatId;

        $this->asActor($agent, static function () use ($creation): void {
            JournalServer::tool(CreateAutomationTool::class, $creation)->assertHasNoErrors();
        });

        return Automation::query()->sole();
    }
}
