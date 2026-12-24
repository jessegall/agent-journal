<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\TurnOnAutomationDraft\TurnOnAutomationDraftCommand;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(TurnOnAutomationDraftCommand::class)]
final class TurnOnAutomationDraftTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_a_complete_draft_becomes_an_automation_that_is_on_with_a_name_from_what_it_does(): void
    {
        [, $home] = $this->workingHome();

        $draft = $this->draftIn(self::chat($home), self::completeFields("Good morning\nEverybody"));
        $automation = $this->turnedOn($draft);

        $this->assertSame(AutomationStatus::On, $automation->status);
        $this->assertSame('Good morning', $automation->title);
        $this->assertTrue($automation->next_at->isDefined());
        $this->assertSame(0, AutomationDraft::query()->count());
    }

    public function test_a_draft_with_something_left_says_which_fields(): void
    {
        [, $home] = $this->workingHome();

        $draft = $this->draftIn(self::chat($home), ['trigger' => ['type' => 'said']]);

        try {
            $this->turnedOn($draft);

            $this->fail('The draft was turned on.');
        } catch (ValidationException $refusal) {
            $this->assertSame(['trigger.phrase', 'action.key'], array_keys($refusal->errors()));
        }

        $this->assertSame(0, Automation::query()->count());
    }

    public function test_a_draft_that_changed_since_it_was_read_is_not_turned_on(): void
    {
        [, $home] = $this->workingHome();

        $draft = $this->draftIn(self::chat($home), self::completeFields());

        $this->changed($draft, ['title' => 'Other']);

        $this->assertThrows(fn () => $this->turnedOn($draft), AutomationRefused::class);
    }

    public function test_the_user_of_the_agent_approves_in_the_same_press_and_somebody_else_does_not(): void
    {
        [$agent, $home, $user] = $this->workingHome();

        $other = $this->newActor();

        $this->domain(InboxesApi::class)->addMember($home, $other->actorId());

        $target = $this->chatOf($user, $agent, $other);
        $fields = self::completeFields();

        $fields['action']['input']['to'] = $target;

        $first = $this->asActor($agent, fn () => $this->draftIn(self::chat($home), $fields));
        $second = $this->asActor($agent, fn () => $this->draftIn(self::chat($home), $fields));
        $approved = $this->asActor($user, fn () => $this->turnedOn($first));
        $waiting = $this->asActor($other, fn () => $this->turnedOn($second));

        $this->assertSame([ReachDecision::Approved, AutomationStatus::On], [$approved->decision, $approved->status]);
        $this->assertSame($user->actorId(), $approved->approver_actor_id->get());

        $this->assertSame(
            [ReachDecision::Pending, AutomationStatus::NeedsYou],
            [$waiting->decision, $waiting->status],
        );
    }

    public function test_a_change_of_an_agent_in_the_draft_of_a_user_still_needs_an_approval(): void
    {
        [$agent, $home, $user] = $this->workingHome();

        $draft = $this->draftIn(self::chat($home), self::completeFields());
        $target = $this->chatOf($user, $agent);

        $changed = $this->asActor(
            $agent,
            fn () => $this->changed($draft, ['action' => ['input' => ['to' => $target]]]),
        );

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->turnedOn($changed)),
            AutomationRefused::class,
        );

        $automation = $this->asActor($user, fn () => $this->turnedOn($changed));

        $this->assertSame($user->actorId(), $automation->actor_id);
        $this->assertSame(ReachDecision::Approved, $automation->decision);
    }

    /**
     * The chat as a place.
     */
    private static function chat(string $inboxId): string
    {
        return RecordReference::to(Inbox::class, $inboxId)->toText();
    }
}
