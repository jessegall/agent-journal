<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Options\Some;
use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Http\Pages\Settings\RequestLogEntryPage;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(RequestLogEntryPage::class)]
final class RequestLogEntryPageTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_request_opens_its_details_in_the_panel_beside_the_log(): void
    {
        $actor = $this->actingOwner();

        $this->get(route('settings.domains.show', 'memory'));

        $entry = RequestLogEntry::query()->newestFirst()->firstOrFail();
        $href = route('settings.request-log.show', $entry->id);

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('panel.openKey', 'request')
            ->where('panel.component.path', 'pages/settings/partials/RequestLogEntryPanel')
            ->where('panel.closeHref', route('settings.request-log'))
            ->where('panel.heading', ChildScreen::of(RequestLogEntryPage::class)->label())
            ->has('panel.tabs', 1)
            ->where('requestLogEntry.entry.path', '/settings/domains/memory')
            ->where('requestLogEntry.entry.status', 200)
            ->where('requestLogEntry.actor.name', $actor->name())
            ->where('requestLogEntry.actor.kind', __('core.pages.settings.request_log.user'))
            ->where('requestLogEntry.actor.href', route('users.index').'#user-'.$actor->actorId())
            ->where('requestLogEntry.contents.0.heading', __('core.pages.settings.request_log.request_headers'))
            ->has('requestLogEntry.contents.0.text')
            ->where('requestLogEntry.pathLabel', __('core.pages.settings.request_log.path_label'))
            ->where('requestLog.items.0.href', $href)
            ->where('requestLog.items.0.actorName', $actor->name())
            ->where('requestLog.items.0.isOpen', true)
            ->etc());
    }

    public function test_a_request_without_an_actor_says_so(): void
    {
        $this->actingOwner();

        $data = RecordServedRequestData::new('GET', '/old', 200, 1);
        $entry = $this->dispatch(new RecordServedRequestCommand($data));

        $this->get(route('settings.request-log.show', $entry->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('requestLogEntry.actor', null)
            ->where('requestLogEntry.noActor', __('core.pages.settings.request_log.no_actor'))
            ->etc());
    }

    public function test_a_request_of_an_agent_links_to_the_agent(): void
    {
        $this->actingOwner();

        $actor = $this->agentActor();
        $agent = Agent::query()->forActorId($actor->actorId())->firstOrFail();
        $data = RecordServedRequestData::new('POST', '/hooks', 200, 1);
        $entry = $this->dispatch(new RecordServedRequestCommand($data, new Some($actor)));

        $this->get(route('settings.request-log.show', $entry->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('requestLogEntry.actor.name', $actor->name())
            ->where('requestLogEntry.actor.kind', __('agents.request_actor.agent'))
            ->where('requestLogEntry.actor.href', route('agents.show', $agent->id))
            ->etc());
    }

    public function test_a_driver_request_is_recorded_as_its_subagent(): void
    {
        $this->actingOwner();

        [, $subagent, $inbox] = $this->assignedFamily();

        $this->openRun($subagent, $inbox);

        $recording = File::json(base_path('tests/Recordings/Hooks/codex-hooks.json'));

        $this->withToken('token-'.$inbox)->postJson('/hooks/codex', $recording['payloads']['session start'])->assertOk();

        $entry = RequestLogEntry::query()->newestFirst()->firstOrFail();

        $this->assertSame($subagent->actorId(), $entry->actor_id->get());

        $this->get(route('settings.request-log.show', $entry->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('requestLogEntry.actor.name', $subagent->name())
            ->where('requestLogEntry.actor.kind', __('agents.request_actor.subagent'))
            ->where('requestLogEntry.actor.href', route('agents.show', $subagent->id))
            ->etc());
    }

    public function test_a_request_that_is_not_there_opens_the_log(): void
    {
        $this->actingOwner();

        $this->withExceptionHandling();

        $this->get(route('settings.request-log.show', '01JZZZZZZZZZZZZZZZZZZZZZZZ'))
            ->assertRedirect(route('settings.request-log'));
    }
}
