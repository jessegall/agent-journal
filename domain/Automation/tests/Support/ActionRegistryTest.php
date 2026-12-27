<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\DraftAccess;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftGapFinder;
use Domain\Automation\Support\Reach;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ActionRegistry::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ActionRegistryTest extends EngineTestCase
{
    use MakesAutomations;
    use SeedsInbox;

    public function test_an_action_reaches_the_chat_that_its_own_field_names(): void
    {
        $actions = $this->app->make(ActionRegistry::class);
        $home = RecordReference::to(Inbox::class, '01home');
        $input = ['text' => 'Come over.', 'team' => '01other'];

        $chatId = $actions->chatReachedBy(NotifyTeam::KEY, $input);
        $reach = Reach::of(self::timeIn('09:00'), $home, $chatId);

        $this->assertSame('01other', $reach->destination->get()->id);
        $this->assertTrue($actions->chatReachedBy(NotifyTeam::KEY, ['text' => 'Come over.'])->isEmpty());
        $this->assertTrue($actions->chatReachedBy('desks.note', $input)->isEmpty());
        $this->assertSame(['text', 'team'], DraftGapFinder::inputNames($actions->available(NotifyTeam::KEY)));
    }

    public function test_an_action_that_does_not_ask_first_is_refused_a_chat_in_its_own_field(): void
    {
        $actor = $this->actor();
        $home = RecordReference::to(Inbox::class, '01home');
        $choice = ChosenActionData::from([
            'key' => NotifyTeam::KEY,
            'input' => ['text' => 'Come over.', 'team' => '01other'],
        ]);

        $this->expectExceptionObject(AutomationRefused::unavailableReach());

        $this->app->make(ActionRegistry::class)->chosenBy($actor, $choice, $home);
    }

    public function test_a_draft_that_reaches_a_chat_by_that_field_is_hidden_from_who_may_not_read_there(): void
    {
        $member = $this->actor();
        $chat = $this->openInbox('Plans', [$member]);
        $access = $this->app->make(DraftAccess::class);

        $definition = new DraftDefinition(['action' => [
            'key' => NotifyTeam::KEY,
            'input' => ['text' => 'Come over.', 'team' => $chat->id],
        ]]);

        $isReadable = static fn (Actor $actor): bool => $access->mayReadDefinition($actor, $definition);

        $this->assertTrue($isReadable($member));
        $this->assertFalse($isReadable($this->newActor()));
    }
}
