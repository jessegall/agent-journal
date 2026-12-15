<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Testing\Attributes\Tests;
use App\Http\Pages\Settings\SettingsPage;
use App\Models\User;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Engine\TestDomainTestCase;

#[Tests(SettingsPage::class)]
final class SettingsPageTest extends TestDomainTestCase
{
    public function test_every_declared_setting_shows_in_its_group_with_its_value(): void
    {
        $this->actingAs($this->user())->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('groups.0.key', SettingGroup::AgentsAtWork->value)
            ->where('groups.0.title', SettingGroup::AgentsAtWork->label())
            ->where('groups.0.line', SettingGroup::AgentsAtWork->line())
            ->where('groups', fn (Collection $groups): bool => $groups->contains(self::holdsBoxes(...)))
            ->where('changedLine', trans_choice('core.pages.settings.changed_line', 0))
            ->where('searchLabel', __('core.pages.settings.search_label'))
            ->where('noMatchText', __('core.pages.settings.no_match_text')));
    }

    /**
     * @return User
     */
    private function user(): User
    {
        $user = new User();

        $user->name = 'Ada';
        $user->email = 'ada@example.com';
        $user->password = 'secret-words';

        $user->save();

        return $user;
    }

    /**
     * Whether the group is storage, with the box label prefix, its line, its unit and its default in words.
     *
     * @param  array<string, mixed>  $group
     * @return bool
     */
    private static function holdsBoxes(array $group): bool
    {
        $setting = $group['settings'][0];

        return $group['key'] === SettingGroup::Storage->value
            && $setting['key'] === 'boxes.label_prefix'
            && $setting['value'] === 'Box'
            && $setting['description'] === 'Comes before every box label.'
            && $setting['unit'] === 'text'
            && $setting['defaultText'] === 'Box text';
    }
}
