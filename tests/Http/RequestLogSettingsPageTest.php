<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Engine\RequestLog\Queries\QueryRecorder;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Pages\Settings\RequestLogSettingsPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RequestLogSettingsPage::class)]
final class RequestLogSettingsPageTest extends EngineTestCase
{
    public function test_the_section_lists_the_requests_the_journal_served_newest_first(): void
    {
        $this->actingOwner();

        $this->get(route('settings'));
        $this->get(route('settings.domains.show', 'memory'));

        $this->get(route('settings.request-log'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::RequestLog->value)
            ->has('section.settings', 2)
            ->where('section.settings.0.key', RequestLogEntry::KEPT)
            ->where('section.settings.1.key', QueryRecorder::SWITCH)
            ->where('sectionComponent.path', 'pages/settings/partials/RequestLog')
            ->has('requestLog.items', 2)
            ->where('requestLog.items.0.entry.path', '/settings/domains/memory')
            ->where('requestLog.items.0.entry.method', 'GET')
            ->where('requestLog.items.0.entry.status', 200)
            ->where('requestLog.items.0.isOpen', false)
            ->where('requestLog.items.1.entry.path', '/settings')
            ->missing('panel.openKey')
            ->etc());
    }

    public function test_the_sidebar_shows_the_request_log_under_diagnostics(): void
    {
        $this->actingOwner();

        $this->get(route('settings.request-log'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sectionGroups.2.label', __('core.pages.settings.groups.diagnostics'))
            ->where('sectionGroups.2.links.1.href', route('settings.request-log'))
            ->where('sectionGroups.2.links.1.isCurrent', true)
            ->etc());
    }
}
