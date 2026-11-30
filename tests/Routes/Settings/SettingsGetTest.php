<?php

declare(strict_types=1);

namespace Tests\Routes\Settings;

use App\Http\Pages\Settings\Index as SettingsPageData;
use App\Http\Pages\Settings\IndexBuilder as SettingsPageBuilder;
use App\Web\Creation\PageFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the settings page.
 */
#[TestsRoute('GET', 'settings.settings')]
final class SettingsGetTest extends GuardedRouteEntryTestCase
{
    public function test_settings_lists_its_groups_and_reads_the_chosen_one(): void
    {
        $this->journal->owner();
        $factory = new PageFactory($this->app);
        $factory->register(SettingsPageData::class, SettingsPageBuilder::class);

        $first = $factory->create(SettingsPageData::class, Request::create('/settings'));
        $tunnel = $factory->create(SettingsPageData::class, Request::create('/settings?section=tunnel'));

        $this->assertSame('index', $first->root->key);
        $this->assertContains('row-display_name', $this->partKeysOf($first));
        $this->assertNotContains('row-tunnel_address', $this->partKeysOf($first));
        $this->assertContains('row-tunnel_address', $this->partKeysOf($tunnel));
    }

    /**
     * @return list<string>
     */
    private function partKeysOf(SettingsPageData $settings): array
    {
        $values = Arr::dot($settings->toArray());

        return array_values(array_filter($values, fn (mixed $value, string $path) => str_ends_with($path, '.key'), ARRAY_FILTER_USE_BOTH));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
