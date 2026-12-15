<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Settings\RequestLogSettingsPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(RequestLogSettingsPage::class)]
final class RequestLogSettingsPageTest extends EngineTestCase
{
    public function test_the_section_lists_the_requests_the_journal_served_newest_first(): void
    {
        $this->actor();

        $this->get(route('settings'));
        $this->get(route('settings.memory'));

        $this->get(route('settings.request-log'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::RequestLog->value)
            ->where('section.settings', [])
            ->where('sectionComponent.path', 'pages/settings/partials/RequestLog')
            ->has('requestLog.entries', 2)
            ->where('requestLog.entries.0.path', '/settings/memory')
            ->where('requestLog.entries.0.method', 'GET')
            ->where('requestLog.entries.0.status', 200)
            ->where('requestLog.entries.1.path', '/settings')
            ->etc());
    }

    public function test_the_sidebar_shows_the_request_log_under_diagnostics_as_recording(): void
    {
        $this->actor();

        $this->get(route('settings.request-log'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sectionGroups.2.label', __('core.pages.settings.groups.diagnostics'))
            ->where('sectionGroups.2.links.0.href', route('settings.request-log'))
            ->where('sectionGroups.2.links.0.isCurrent', true)
            ->where('sectionGroups.2.links.0.note', __('core.pages.settings.recording_note'))
            ->where('sectionGroups.2.links.0.noteTone', 'good')
            ->etc());
    }
}
