<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Options\Some;
use App\Http\Live\LiveGroup;
use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Events\IntegrationCallCreated;
use Domain\Integrations\Http\Pages\IntegrationCallsPage;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(IntegrationCallsPage::class)]
final class IntegrationCallsPageTest extends EngineTestCase
{
    use OpensRecordMenus;
    use ReadsLiveEvents;
    use SeedsChanges;

    public function test_the_calls_stand_newest_first_and_one_outcome_narrows_them(): void
    {
        $this->startCalls();

        $address = route('integrations.calls', $this->account->id);
        $agent = $this->agent->name();

        $page = $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('selectedKey', $this->account->id)
            ->where('detail.component.path', 'components/reader/CallsReader')
            ->has('callList.calls', 4)
            ->where('callList.calls.0.action', 'Call 4')
            ->where('callList.calls.0.caller', "{$agent} · Weather")
            ->where('callList.calls.0.outcomeLabel', __('integrations.call_outcome.no_answer'))
            ->where('callList.filters.choices.0.isCurrent', true));

        $refused = $page->inertiaProps('callList.filters.choices.2');

        $this->assertSame(__('integrations.call_outcome.refused'), $refused['label']);

        $this->get($address.$refused['href'])->assertInertia(fn (AssertableInertia $page) => $page
            ->has('callList.calls', 1)
            ->where('callList.calls.0.action', 'Call 2')
            ->where('callList.filters.choices.2.isCurrent', true));
    }

    public function test_the_calls_are_read_again_for_a_call_of_this_integration_alone(): void
    {
        $this->startCalls();

        $place = "IntegrationCallEvent@integration:{$this->account->id}";

        $this->assertSame([$place], $this->liveEventsOf(route('integrations.calls', $this->account->id), 'callList'));

        $sentNames = LiveGroup::broadcastNamesOf(new IntegrationCallCreated('call', 'actor', $this->account->id));

        $this->assertContains($place, $sentNames);
    }

    public function test_every_user_sees_the_calls_of_the_integration(): void
    {
        $this->startCalls();

        $this->get(route('integrations.show', $this->account->id))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('detail.component.path', 'components/reader/IntegrationReader')
                ->has('overview.calls', 3)
                ->where('overview.callCount', 4)
                ->where('overview.state', __('integrations.readiness.sign_in_refused'))
                ->where('overview.refusal', 'Token refused')
                ->where('overview.signIn', 'Token')
                ->where('overview.actions.0.request', 'GET /forecast/{city}')
                ->where('overview.actions.1.permission', 'Needs approval')
                ->where('overview.versions.0.change', 'Added')
                ->where('overview.versions.0.undo', null)
                ->where('reader.facts.0', "Set up by {$this->owner->name()}")
                ->where('reader.contextMenu.mark', $this->opensMenu(
                    static fn (AssertableJson $menu): AssertableJson => $menu
                        ->where('groups.0.items.0.label', 'Sign in')
                )),
        );

        $this->actingAs($this->newActor());

        $this->get(route('integrations.calls', $this->account->id))->assertOk();
        $this->get(route('integrations.show', $this->account->id))->assertOk();
    }

    public function test_a_change_stands_in_the_history_with_undo_for_the_owner(): void
    {
        $this->startChat();

        $this->replaceService($this->account, $this->draftWithChangedAlert($this->account));

        $address = route('integrations.show', $this->account->id);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('overview.versionCount', 2)
            ->where('overview.versions.0.title', 'Version 2')
            ->where('overview.versions.0.change', '1 changed')
            ->where('overview.versions.0.credit', "By {$this->owner->name()}")
            ->where('overview.versions.0.undo.confirm', 'Undo version 2?')
            ->where('overview.versions.1.undo', null));
    }

    /**
     * Four calls of the agent in the chat, each with another outcome; the second refused the key.
     */
    private function startCalls(): void
    {
        $this->startChat();

        $outcomes = [CallOutcome::Denied, CallOutcome::Refused, CallOutcome::Denied, CallOutcome::NoAnswer];

        foreach ($outcomes as $index => $outcome) {
            $data = CreateIntegrationCallData::new(
                $this->agent->actorId(),
                'Call '.($index + 1),
                $outcome,
                new Some($this->chatId),
                isSignInRefused: $outcome->is(CallOutcome::Refused),
            );

            $this->travel(1)->seconds();

            $this->dispatch(new CreateIntegrationCallCommand($this->account->id, $data));
        }
    }
}
