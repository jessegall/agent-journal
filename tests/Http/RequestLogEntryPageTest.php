<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Http\Pages\Settings\RequestLogEntryPage;
use App\Http\Screens\Attributes\ChildScreen;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(RequestLogEntryPage::class)]
final class RequestLogEntryPageTest extends EngineTestCase
{
    public function test_a_request_opens_its_details_in_the_panel_beside_the_log(): void
    {
        $this->actor();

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
            ->where('requestLogEntry.contents.0.heading', __('core.pages.settings.request_log.request_headers'))
            ->has('requestLogEntry.contents.0.text')
            ->where('requestLogEntry.pathLabel', __('core.pages.settings.request_log.path_label'))
            ->where('requestLog.items.0.href', $href)
            ->where('requestLog.items.0.isOpen', true)
            ->etc());
    }

    public function test_a_request_that_is_not_there_opens_the_log(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('settings.request-log.show', '01JZZZZZZZZZZZZZZZZZZZZZZZ'))
            ->assertRedirect(route('settings.request-log'));
    }
}
