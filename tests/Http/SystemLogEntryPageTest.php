<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Pages\Settings\SystemLogEntryPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSystemLog;

#[TestSubject(SystemLogEntryPage::class)]
final class SystemLogEntryPageTest extends EngineTestCase
{
    use SeedsSystemLog;

    public function test_an_entry_opens_its_details_in_the_panel_beside_the_log(): void
    {
        $this->actingOwner();

        $entryId = $this->loggedError('broken');

        $this->get(route('settings.system-log.show', $entryId))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('panel.openKey', 'entry')
            ->where('panel.component.path', 'pages/settings/partials/SystemLogEntryPanel')
            ->where('panel.closeHref', route('settings.system-log'))
            ->where('systemLogEntry.entry.message', 'broken')
            ->has('systemLogEntry.entry.loggedTimes', 1)
            ->where('systemLog.items.0.href', route('settings.system-log.show', $entryId))
            ->etc());
    }

    public function test_an_entry_that_is_not_there_opens_the_log(): void
    {
        $this->actingOwner();

        $this->withExceptionHandling();

        $this->get(route('settings.system-log.show', '01JZZZZZZZZZZZZZZZZZZZZZZZ'))
            ->assertRedirect(route('settings.system-log'));
    }
}
