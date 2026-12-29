<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Http\Pages\Settings\SystemLogEntryPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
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

    #[WritesRecords('Only an entry from before each time was kept holds fewer times than it counted.')]
    public function test_an_entry_that_kept_fewer_times_than_it_counted_says_how_many_of_how_many(): void
    {
        $this->actingOwner();

        $entryId = $this->loggedError('broken');

        SystemLogEntry::query()->whereKey($entryId)->update(['times_logged' => 676]);

        $label = __('core.pages.settings.system_log.newest_times_label', [
            'count' => 1,
            'total' => 676,
        ]);

        $this->get(route('settings.system-log.show', $entryId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('systemLogEntry.eachTimeLabel', $label)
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
