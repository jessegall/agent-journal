<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Machinery;

use Domain\Problems\Commands\RecordBrowserErrors\RecordBrowserErrorsCommand;
use Domain\Problems\Dtos\BrowserError;
use Domain\Problems\Http\ProblemPillReader;
use Domain\Problems\Tests\TestCase;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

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

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
