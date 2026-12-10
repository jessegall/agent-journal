<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Machinery;

use App\Http\Enums\PageData;
use Domain\Problems\Commands\RecordBrowserErrors\RecordBrowserErrorsCommand;
use Domain\Problems\Dtos\BrowserError;
use Domain\Problems\Http\ProblemPillReader;
use Domain\Problems\Tests\TestCase;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The owner's pages carry the problems summary; the console is read only when a reload asks for it, as a list
 * Inertia's infinite scroll adds further pages to.
 */
#[TestsMachinery(ProblemPillReader::class)]
final class ProblemPillReaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_console_is_read_only_on_request_and_comes_as_a_scrolled_list(): void
    {
        $owner = $this->journal->owner()->installProfiles()->ownerUser();
        $error = new BrowserError('TypeError: x is undefined', 'resources/js/app.ts:12');
        $this->journal->asOwner(new RecordBrowserErrorsCommand([$error]));

        $this->actingAs($owner)->get(route('settings.settings'))->assertInertia(
            fn (AssertableInertia $page) => $page->has('problemSummary')
                ->missing('problemConsole')
                ->reloadOnly('problemConsole', fn (AssertableInertia $reload) => $reload->has('problemConsole.items', 1)),
        );
    }

    public function test_the_history_reads_alone_and_the_summary_follows_the_problems_event(): void
    {
        $owner = $this->journal->owner()->installProfiles()->ownerUser();

        $this->actingAs($owner)->get(route('settings.settings'))->assertInertia(
            fn (AssertableInertia $page) => $page->missing('problemHistory')
                ->missing('problemTransitions')
                ->reloadOnly('problemHistory', fn (AssertableInertia $reload) => $reload->has('problemHistory.items')
                    ->missing('problemConsole')
                    ->missing('problemHelp')),
        )->assertViewHas('page', fn (array $page) => $page['liveProps']['problemSummary']['listeners'][0]['events']
            === [PageData::Problems->eventName()]);
    }

    public function test_anyone_but_the_owner_gets_none_of_the_problem_props(): void
    {
        $this->journal->owner()->user('Member')->admitInboxMember('Member')->actAsInboxMember('Member');

        $this->assertSame([], $this->app->make(ProblemPillReader::class)->props());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
