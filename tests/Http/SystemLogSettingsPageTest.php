<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Filters\SystemLogFilter;
use App\Http\Pages\Settings\SystemLogSettingsPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSystemLog;

#[TestSubject(SystemLogSettingsPage::class)]
final class SystemLogSettingsPageTest extends EngineTestCase
{
    use SeedsSystemLog;

    public function test_the_section_lists_what_was_logged_newest_first(): void
    {
        $this->actingOwner();

        $first = $this->loggedWarning('first');

        $this->travel(1)->seconds();

        $last = $this->loggedError('last');

        $this->get(route('settings.system-log'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::SystemLog->value)
            ->where('sectionComponent.path', 'pages/settings/partials/SystemLog')
            ->has('systemLog.items', 2)
            ->where('systemLog.items.0.id', $last)
            ->where('systemLog.items.1.id', $first)
            ->missing('panel.openKey')
            ->etc());
    }

    public function test_the_filter_and_the_search_limit_the_log(): void
    {
        $this->actingOwner();

        $warning = $this->loggedWarning('slow answer');
        $error = $this->loggedError('broken answer');

        $this->get(route('settings.system-log', ['filter' => SystemLogFilter::Errors->value]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('systemLog.items', 1)
                ->where('systemLog.items.0.id', $error)
                ->where('systemLog.filters.choices.1.isCurrent', true)
                ->etc());

        $this->get(route('settings.system-log', ['search' => 'slow']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('systemLog.items', 1)
                ->where('systemLog.items.0.id', $warning)
                ->etc());
    }
}
