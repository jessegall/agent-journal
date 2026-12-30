<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Automation\Http\Pages\AutomationDraftPage;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AutomationDraftPage::class)]
final class AutomationDraftPageTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_the_drafts_stand_on_top_of_the_list_with_what_is_left_and_in_the_count(): void
    {
        [, $home] = $this->workingHome();

        $draft = $this->draftIn(self::chat($home), ['trigger' => [
            'type' => 'said',
            'phrase' => 'stuck',
        ]]);

        $this->turnedOn($this->draftIn(self::chat($home), self::completeFields()));

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.total', 2)
            ->has('results.items', 2)
            ->where('results.items.0.key', $draft->id)
            ->where('results.items.0.section', 'drafts')
            ->where('results.items.0.label', __('automation.draft.new'))
            ->where('results.items.0.when', '“stuck”')
            ->where('results.items.0.what', null)
            ->where('results.items.0.iconStatusLabel', trans_choice('automation.draft.left', 1))
            ->where('results.sections.0.total', 1)
            ->where('results.sections.0.label', __('automation.draft.group')));

        $this->get('/automations?state=on')->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 1));
    }

    public function test_the_page_shows_what_is_known_and_saves_one_field_at_a_time(): void
    {
        [, $home] = $this->workingHome();

        $draft = $this->draftIn(self::chat($home), self::completeFields());
        $address = "/automations/{$draft->id}/draft";

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('automation/Draft')
            ->missing('results')
            ->where('breadcrumbs.0.href', route('automations.index'))
            ->where('draft.name', 'Good morning')
            ->where('draft.approvals', [])
            ->where('draft.turnOn.label', __('automation.draft.turn_on'))
            ->where('draft.trigger.localTime', '2027-02-01T10:00')
            ->where('draft.left', [])
            ->where('draft.canChange', true));

        $this->from($address)
            ->post("/actions/ChangeAutomationDraftCommand/{$draft->id}", ['fields' => ['title' => 'Morning']])
            ->assertRedirect($address);

        $changed = $this->storedDraft($draft->id);

        $this->assertSame('Morning', $changed->definition()->title());
        $this->assertSame('Good morning', $changed->definition()->textOf('action.input.text'));
    }

    public function test_run_now_shows_the_run_with_how_it_ended_and_a_way_to_what_it_made(): void
    {
        [, $home] = $this->workingHome();

        $draft = $this->draftIn(self::chat($home), self::completeFields());
        $address = "/automations/{$draft->id}/draft";

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('draftRuns', []));

        $this->from($address)
            ->post("/actions/RunAutomationDraftCommand/{$draft->id}", [
                'version' => $draft->version,
                'requestKey' => 'once',
            ])
            ->assertRedirect($address);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('draftRuns', 1)
            ->where('draftRuns.0.hasSucceeded', true)
            ->where('draftRuns.0.hasFailed', false)
            ->has('draftRuns.0.href')
            ->where('draft.run.disabledReason', null));
    }

    public function test_the_page_says_which_agent_changed_it_last_and_that_one_writes_in_it_now(): void
    {
        [$agent, $home] = $this->workingHome();

        $draft = $this->asActor($agent, fn () => $this->draftIn(self::chat($home), ['title' => 'Errors']));
        $address = "/automations/{$draft->id}/draft";

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('draft.editorMark.markUrl')
            ->where('draft.isWriting', true));

        $this->changed($draft, self::completeFields());

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('draft.isWriting', false)
            ->where('draft.editorMark', null));
    }

    public function test_another_user_opens_the_draft_of_a_chat_that_their_list_leaves_out(): void
    {
        [, $home] = $this->workingHome();

        $draft = $this->draftIn(self::chat($home), self::completeFields());
        $other = $this->newActor();

        $this->actingAs($other);

        $this->current()->actAs($other);

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 0));

        $this->get("/automations/{$draft->id}/draft")->assertOk();
    }

    public function test_what_an_agent_put_in_it_beyond_its_chat_waits_for_the_approval_of_its_user(): void
    {
        [$agent, $home, $user] = $this->workingHome();

        $other = $this->chatOf($user, $agent);
        $draft = $this->draftIn(self::chat($home), self::completeFields());

        $this->asActor($agent, fn () => $this->changed($draft, ['action' => ['input' => ['to' => $other]]]));

        $this->get("/automations/{$draft->id}/draft")->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('draft.approvals', 1)
            ->where('draft.approvals.0.title', __('automation.approval.writes'))
            ->where('draft.turnOn.label', __('automation.chat.approve')));

        $this->changed($draft, ['action' => ['input' => ['to' => null]]]);

        $this->get("/automations/{$draft->id}/draft")->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('draft.approvals', 0));
    }

    /**
     * The chat as a place.
     */
    private static function chat(string $inboxId): string
    {
        return RecordReference::to(Inbox::class, $inboxId)->toText();
    }
}
