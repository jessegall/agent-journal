<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Records\RecordReference;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\WaitingDraftSource;
use Domain\Core\Inboxes\Models\Inbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsWaitingRecords;

#[TestSubject(WaitingDraftSource::class)]
final class WaitingDraftSourceTest extends EngineTestCase
{
    use MakesDrafts;
    use ReadsWaitingRecords;
    use UsesAutomationTools;

    public function test_a_draft_waits_for_the_user_of_its_agent_once_nothing_is_left_but_to_turn_it_on(): void
    {
        [$agent, $home, $user] = $this->workingHome();

        $chat = RecordReference::to(Inbox::class, $home);
        $draft = $this->asActor($agent, fn (): AutomationDraft => $this->draftIn($chat->toText()));

        $this->assertSame([], $this->waitingFor($user, AutomationDraft::class));

        $complete = $this->asActor($agent, fn (): AutomationDraft => $this->changed($draft, self::completeFields()));
        [$waiting] = $this->waitingFor($user, AutomationDraft::class);

        $this->assertSame(route('automation_drafts.show', $draft->id), $waiting->address);
        $this->assertTrue($waiting->place->get()->equals($chat));
        $this->assertOnlyItsAskerFinds($user, AutomationDraft::class);
        $this->assertSame([], $this->waitingFor($this->newActor(), AutomationDraft::class));

        $this->turnedOn($complete);

        $this->assertSame([], $this->waitingFor($user, AutomationDraft::class));
    }
}
